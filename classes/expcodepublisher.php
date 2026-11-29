<?php
/**
 * File containing the expCodePublisher class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_code
 */

/**
 * Publishing a draft: the file must still be the one the draft started from (else 409 with the file as it is now),
 * masked secrets are put back, the lint gate runs (php -l, the template compiler, JSON), the previous version is
 * copied to var/<site>/code/backup/<time>-<user>/<path>, the file is written in one rename, committed to its own
 * repository when GitCommit=enabled, the caches the file affects are cleared, and the change is recorded to the
 * audit. Each step adds a line to the output panel.
 */
class expCodePublisher
{
    /** @var expCodeWorkspace */
    protected $workspace;
    /** @var expCodeSecrets */
    protected $secrets;
    /** @var string[] */
    protected $output = array();

    public function __construct( expCodeWorkspace $workspace, expCodeSecrets $secrets )
    {
        $this->workspace = $workspace;
        $this->secrets = $secrets;
    }

    /** @return string[] */
    public function output()
    {
        return $this->output;
    }

    /**
     * @param string $path normalized
     * @param string $content as the browser has it (masked)
     * @param string $baseHash SHA-256 of the file the draft started from ("" for a new file)
     * @param array $commit prefix, text, author (user|installation), user (eZUser)
     * @return array hash, backup, commit
     * @throws expCodeException
     */
    public function publish( $path, $content, $baseHash, array $commit = array() )
    {
        $abs = $this->workspace->absolute( $path );
        $exists = is_file( $abs );
        $current = $exists ? (string)file_get_contents( $abs ) : null;
        $currentHash = $exists ? hash( 'sha256', $current ) : '';
        if ( (string)$baseHash !== $currentHash )
        {
            $masked = $current === null ? '' : $this->secrets->mask( $current, $path )['text'];
            throw new expCodeException( 409, 'The file changed since your draft was started. Compare and publish again.',
                                        array( 'current' => $masked, 'hash' => $currentHash ) );
        }
        if ( $exists ? !is_writable( $abs ) : !is_writable( dirname( $abs ) ) )
            throw new expCodeException( 423, 'The file cannot be written by the web server (it is read-only).' );

        $content = $this->secrets->unmask( (string)$content, $current, $path );
        $this->lint( $path, $content );

        $backup = '';
        if ( $exists )
        {
            $backup = $this->backup( $path, $current, isset( $commit['user'] ) ? $commit['user'] : null );
            $this->output[] = 'backup: ' . $backup;
        }
        $this->write( $abs, $content, $exists );
        $hash = hash( 'sha256', $content );
        $this->output[] = 'written: ' . $path . ' (' . strlen( $content ) . ' bytes)';

        $commitResult = array( 'ok' => false, 'commit' => '', 'repository' => '', 'output' => 'git commit disabled' );
        $ini = eZINI::instance( 'code.ini' );
        if ( $ini->variable( 'CodeSettings', 'GitCommit' ) === 'enabled' )
        {
            list( $name, $email ) = self::author( isset( $commit['author'] ) ? $commit['author'] : '', isset( $commit['user'] ) ? $commit['user'] : null );
            $message = expCodeGit::message( isset( $commit['prefix'] ) ? $commit['prefix'] : '', isset( $commit['text'] ) ? $commit['text'] : '',
                                            $path, (array)$ini->variable( 'CodeSettings', 'CommitPrefixes' ) );
            $commitResult = expCodeGit::commitFile( $abs, $message, $name, $email );
            $this->output[] = $commitResult['ok'] ? 'git: committed ' . $commitResult['commit'] . ' in ' . $commitResult['repository'] . ': ' . $message
                                                  : 'git: not committed (' . $commitResult['output'] . ')';
        }
        foreach ( $this->clearCaches( $path ) as $line )
            $this->output[] = $line;
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'system.template.change', array( 'object' => array( 'type' => 'file', 'id' => $path ), 'verb' => 'change',
                'before' => array( 'sha256' => $exists ? $currentHash : null ), 'after' => array( 'sha256' => $hash ),
                'source' => 'exp_code' ) );
        return array( 'hash' => $hash, 'backup' => $backup, 'commit' => $commitResult['commit'] );
    }

    /**
     * The lint gate: errors refuse the publish (422 with the problems), warnings are only shown.
     *
     * @param string $path
     * @param string $content
     * @throws expCodeException 422
     */
    public function lint( $path, $content )
    {
        $problems = array();
        $lang = expCodeWorkspace::language( $path );
        if ( $lang === 'php' || ( $lang === 'ini' && substr( $path, -4 ) === '.php' ) )
        {
            $result = self::phpLint( $content );
            if ( $result !== true )
                $problems[] = array( 'severity' => 'error', 'source' => 'php -l', 'message' => $result['message'], 'line' => $result['line'] );
            else
                $this->output[] = 'php -l: no syntax errors';
        }
        else if ( $lang === 'exptpl' )
        {
            foreach ( self::templateLint( $content ) as $problem )
                $problems[] = $problem;
            if ( !$problems )
                $this->output[] = 'template compiler: no errors';
        }
        else if ( $lang === 'json' )
        {
            json_decode( $content );
            if ( json_last_error() !== JSON_ERROR_NONE )
                $problems[] = array( 'severity' => 'error', 'source' => 'json', 'message' => json_last_error_msg(), 'line' => 0 );
        }
        $errors = array_filter( $problems, function ( $p ) { return $p['severity'] === 'error'; } );
        foreach ( $problems as $p )
            $this->output[] = $p['severity'] . ' (' . $p['source'] . ( $p['line'] ? ', line ' . $p['line'] : '' ) . '): ' . $p['message'];
        if ( $errors )
            throw new expCodeException( 422, 'The file has errors; it was not published.', array( 'problems' => array_values( $problems ) ) );
    }

    /**
     * php -l of a text with the PHP command line binary.
     *
     * @param string $content
     * @return true|array message, line
     */
    public static function phpLint( $content )
    {
        $file = self::tempFile( 'php', $content );
        $binary = self::phpBinary();
        $proc = @proc_open( array( $binary, '-n', '-l', $file ), array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
        if ( !is_resource( $proc ) )
        {
            @unlink( $file );
            return array( 'message' => 'php -l could not be started (' . $binary . ')', 'line' => 0 );
        }
        $out = stream_get_contents( $pipes[1] ) . stream_get_contents( $pipes[2] );
        fclose( $pipes[1] );
        fclose( $pipes[2] );
        $code = proc_close( $proc );
        @unlink( $file );
        if ( $code === 0 )
            return true;
        $line = preg_match( '/on line (\d+)/', $out, $m ) ? (int)$m[1] : 0;
        $message = trim( preg_replace( '/ in \S+ on line \d+/', '', preg_replace( '/^Errors parsing.*$/m', '', $out ) ) );
        return array( 'message' => $message !== '' ? $message : 'syntax error', 'line' => $line );
    }

    /** The PHP command line binary: code.ini PhpBinary, else the one next to this PHP, else php. */
    public static function phpBinary()
    {
        $ini = eZINI::instance( 'code.ini' );
        $set = $ini->hasVariable( 'CodeSettings', 'PhpBinary' ) ? trim( (string)$ini->variable( 'CodeSettings', 'PhpBinary' ) ) : '';
        if ( $set !== '' )
            return $set;
        if ( PHP_SAPI === 'cli' && PHP_BINARY )
            return PHP_BINARY;
        $near = PHP_BINDIR . '/php';
        return is_executable( $near ) ? $near : 'php';
    }

    /**
     * The template compiler's errors and warnings for a template text.
     *
     * @param string $content
     * @return array[] severity, source, message, line
     */
    public static function templateLint( $content )
    {
        $file = self::tempFile( 'tpl', $content );
        $problems = array();
        try
        {
            $tpl = eZTemplate::factory();
            $data = $tpl->validateTemplateFile( $file, true );
            if ( is_array( $data ) )
            {
                foreach ( array( 'error' => 'errors', 'warning' => 'warnings' ) as $severity => $key )
                {
                    foreach ( isset( $data[$key] ) ? (array)$data[$key] : array() as $entry )
                    {
                        $text = is_array( $entry ) ? ( isset( $entry['text'] ) ? $entry['text'] : implode( ' ', array_filter( $entry, 'is_string' ) ) ) : (string)$entry;
                        $line = 0;
                        if ( is_array( $entry ) && isset( $entry['placement'] ) && is_array( $entry['placement'] ) && isset( $entry['placement'][0][0] ) )
                            $line = (int)$entry['placement'][0][0];
                        else if ( preg_match( '/@\s*\S+?:(\d+)/', $text, $m ) )
                            $line = (int)$m[1];
                        $problems[] = array( 'severity' => $severity, 'source' => 'template compiler',
                                             'message' => trim( str_replace( $file, '', $text ) ), 'line' => $line );
                    }
                }
            }
            $tpl->resetErrorLog();
        }
        catch ( Throwable $e )
        {
            $problems[] = array( 'severity' => 'error', 'source' => 'template compiler', 'message' => $e->getMessage(), 'line' => 0 );
        }
        @unlink( $file );
        return $problems;
    }

    /** @return string a temporary file below var/<site>/cache/exp_code/lint */
    protected static function tempFile( $suffix, $content )
    {
        $dir = eZSys::cacheDirectory() . '/exp_code/lint';
        if ( !is_dir( $dir ) )
            eZDir::mkdir( $dir, false, true );
        $file = $dir . '/' . bin2hex( random_bytes( 8 ) ) . '.' . $suffix;
        file_put_contents( $file, $content );
        return $file;
    }

    /**
     * Copies the previous version.
     *
     * @return string the backup file, relative to the installation
     */
    protected function backup( $path, $current, $user )
    {
        $dir = trim( (string)eZINI::instance( 'code.ini' )->variable( 'CodeSettings', 'BackupDirectory' ), '/' );
        $who = $user instanceof eZUser ? (int)$user->attribute( 'contentobject_id' ) : 0;
        $target = eZSys::varDirectory() . '/' . ( $dir !== '' ? $dir : 'code/backup' ) . '/' . date( 'Ymd-His' ) . '-' . $who . '/' . $path;
        if ( !is_dir( dirname( $target ) ) )
            eZDir::mkdir( dirname( $target ), false, true );
        if ( file_put_contents( $target, $current ) === false )
            throw new expCodeException( 500, 'The backup could not be written; nothing was published.' );
        return $target;
    }

    /** Writes through a temporary file in the same folder and one rename, keeping the file's mode. */
    protected function write( $abs, $content, $exists )
    {
        $mode = $exists ? ( fileperms( $abs ) & 0777 ) : null;
        $tmp = dirname( $abs ) . '/.' . basename( $abs ) . '.exp_code.' . bin2hex( random_bytes( 4 ) );
        if ( file_put_contents( $tmp, $content ) === false )
            throw new expCodeException( 500, 'The file could not be written.' );
        if ( $mode === null )
        {
            $perm = eZINI::instance()->variable( 'FileSettings', 'StorageFilePermissions' );
            $mode = $perm ? octdec( $perm ) : 0644;
        }
        @chmod( $tmp, $mode );
        if ( !@rename( $tmp, $abs ) )
        {
            @unlink( $tmp );
            throw new expCodeException( 500, 'The file could not be replaced.' );
        }
        clearstatcache( true, $abs );
        if ( function_exists( 'opcache_invalidate' ) )
            @opcache_invalidate( $abs, true );
    }

    /**
     * Clears what the file affects: templates the template and content caches, INI files the INI cache, styles and
     * scripts the packer, PHP classes nothing here (exp:velocity deploy, C4).
     *
     * @param string $path
     * @return string[] output lines
     */
    public function clearCaches( $path )
    {
        $lang = expCodeWorkspace::language( $path );
        $ids = array();
        if ( $lang === 'exptpl' )
            $ids = array( 'template', 'template-block', 'content' );
        else if ( $lang === 'ini' )
            $ids = array( 'ini', 'global_ini', 'template', 'template-block', 'content' );
        else if ( in_array( $lang, array( 'css', 'javascript' ), true ) )
            $ids = array( 'ezjscore-packer', 'template-block' );
        else if ( substr( $path, -3 ) === '.ts' )
            $ids = array( 'translation', 'template', 'content' );
        if ( !$ids )
            return array( 'caches: nothing to clear for this file' );
        $known = array();
        foreach ( (array)eZCache::fetchList() as $entry )
            $known[$entry['id']] = true;
        $ids = array_values( array_filter( $ids, function ( $id ) use ( $known ) { return isset( $known[$id] ); } ) );
        if ( $ids )
            eZCache::clearByID( $ids );
        if ( $lang === 'exptpl' )
            eZTemplateDesignResource::clearInMemoryCache();
        return array( 'caches: cleared ' . implode( ', ', $ids ) );
    }

    /**
     * The commit author: the signed-in user, or the installation's identity.
     *
     * @return string[] name, email
     */
    public static function author( $choice, $user )
    {
        $ini = eZINI::instance( 'code.ini' );
        $choice = $choice !== '' ? $choice : (string)$ini->variable( 'CodeSettings', 'GitAuthor' );
        if ( $choice === 'user' && $user instanceof eZUser && $user->isRegistered() )
        {
            $object = $user->contentObject();
            $name = $object ? (string)$object->attribute( 'name' ) : (string)$user->attribute( 'login' );
            return array( $name !== '' ? $name : (string)$user->attribute( 'login' ), (string)$user->attribute( 'email' ) );
        }
        return array( (string)$ini->variable( 'CodeSettings', 'GitAuthorName' ), (string)$ini->variable( 'CodeSettings', 'GitAuthorEmail' ) );
    }
}
