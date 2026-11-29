<?php
/**
 * File containing the expCodeApi class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_code
 */

/**
 * The JSON interface of the workbench (POST visual/codeapi, body {"action": ..., ...}, header X-CSRF-Token):
 * bootstrap, tree, open, find, saveDraft, discardDraft, drafts, publish, overrides, sources, resolveUrl,
 * saveSettings, reveal. Every file action checks the path (expCodeWorkspace) and the policy (expCodeAccess) first.
 */
class expCodeApi
{
    /** @var expCodeWorkspace */
    protected $workspace;
    /** @var expCodeAccess */
    protected $access;
    /** @var expCodeSecrets */
    protected $secrets;
    /** @var eZUser */
    protected $user;

    public function __construct( expCodeWorkspace $workspace = null, expCodeAccess $access = null, expCodeSecrets $secrets = null, eZUser $user = null )
    {
        $this->workspace = $workspace ?: new expCodeWorkspace();
        $this->access = $access ?: new expCodeAccess( $this->workspace );
        $this->secrets = $secrets ?: new expCodeSecrets();
        $this->user = $user ?: eZUser::currentUser();
    }

    /**
     * Runs one action.
     *
     * @param array $request the decoded body
     * @return array the answer
     * @throws expCodeException
     */
    public function handle( array $request )
    {
        $action = isset( $request['action'] ) ? (string)$request['action'] : '';
        if ( !$this->access->has( 'read' ) )
            throw new expCodeException( 403, 'You do not have access to Exponential Code.' );
        switch ( $action )
        {
            case 'bootstrap': return $this->bootstrap( $request );
            case 'tree': return $this->tree( $request );
            case 'open': return $this->open( $request );
            case 'find': return $this->find( $request );
            case 'saveDraft': return $this->saveDraft( $request );
            case 'discardDraft': return $this->discardDraft( $request );
            case 'drafts': return array( 'drafts' => $this->drafts() );
            case 'publish': return $this->publish( $request );
            case 'overrides': return $this->overrides( $request );
            case 'sources': return $this->sources( $request );
            case 'resolveUrl': return $this->resolveUrl( $request );
            case 'saveSettings': return $this->saveSettings( $request );
            case 'reveal': return $this->reveal( $request );
            case 'catalog': return expCodeLanguage::catalog() + array( 'overrideKeys' => expCodeOverrideWizard::KEYS );
            case 'doc': return array( 'markdown' => expCodeLanguage::doc( isset( $request['kind'] ) ? (string)$request['kind'] : '', isset( $request['name'] ) ? (string)$request['name'] : '' ) );
            case 'lint': return $this->lint( $request );
            case 'definition': return $this->definition( $request );
            case 'iniSchema': return $this->iniSchema( $request );
            case 'whereUsed': return $this->whereUsed( $request );
            case 'runtimeErrors': return $this->runtimeErrors( $request );
            case 'format': return $this->format( $request );
            case 'outline': return $this->outline( $request );
            case 'overrideTargets': return array( 'targets' => expCodeOverrideWizard::targets(), 'keys' => expCodeOverrideWizard::KEYS );
            case 'overridePlan': return $this->overrideWizard( $request, false );
            case 'overrideApply': return $this->overrideWizard( $request, true );
            case 'previewUrl': return $this->previewUrl( $request );
            case 'assetInfo': return $this->assetInfo( $request );
            case 'compareBase': return $this->compareBase( $request );
            case 'tokens': return $this->tokens( $request );
            case 'scmRepos': return $this->scmRepos();
            case 'scmChanges': return $this->scmChanges( $request );
            case 'scmShow': return $this->scmShow( $request );
            case 'scmBlame': return $this->scmBlame( $request );
            case 'scmCommit': return $this->scmCommit( $request );
            case 'timeline': return $this->timeline( $request );
            case 'changesets': return $this->changesets();
            case 'assignChangeset': return $this->assignChangeset( $request );
            case 'publishChangeset': return $this->publishChangeset( $request );
            case 'journal': return array( 'entries' => $this->journalVisible( expCodeJournal::recent( 50 ) ) );
            case 'revert': return $this->revertEntry( $request );
            case 'backupRead': return $this->backupRead( $request );
            case 'restoreBackup': return $this->restoreBackup( $request );
            case 'deletedFiles': return $this->deletedFiles();
            case 'search': return $this->search( $request );
            case 'replace': return $this->replace( $request );
            case 'readChunk': return $this->readChunk( $request );
        }
        throw new expCodeException( 400, 'Unknown action.' );
    }

    protected function path( array $request, $key = 'path' )
    {
        return expCodeWorkspace::normalize( isset( $request[$key] ) ? (string)$request[$key] : '' );
    }

    protected function userID()
    {
        return (int)$this->user->attribute( 'contentobject_id' );
    }

    protected function bootstrap( array $request )
    {
        $ini = eZINI::instance( 'code.ini' );
        return array(
            'roots' => $this->workspace->roots(),
            'access' => $this->access->summary(),
            'settings' => expCodeUserSettings::effective(),
            'settingsText' => expCodeUserSettings::text( 'settings' ),
            'keybindingsText' => expCodeUserSettings::text( 'keybindings' ),
            'drafts' => $this->drafts(),
            'siteAccesses' => expCodeOverrides::siteAccesses(),
            'siteAccess' => isset( $GLOBALS['eZCurrentAccess']['name'] ) ? (string)$GLOBALS['eZCurrentAccess']['name'] : '',
            'commitPrefixes' => array_values( (array)$ini->variable( 'CodeSettings', 'CommitPrefixes' ) ),
            'gitCommit' => $ini->variable( 'CodeSettings', 'GitCommit' ) === 'enabled',
            'user' => array( 'login' => (string)$this->user->attribute( 'login' ) ),
        );
    }

    protected function tree( array $request )
    {
        $path = $this->path( $request );
        $entries = array();
        foreach ( $this->workspace->listDir( $path ) as $entry )
        {
            // a Designer sees the folders that lead to design files, and the design files
            if ( !$this->access->allows( 'read', $entry['path'] ) && !( $entry['type'] === 'dir' && $this->leadsToReadable( $entry['path'] ) ) )
                continue;
            if ( $entry['type'] === 'file' )
            {
                $entry['secret'] = $this->secrets->isSecretFile( $entry['path'] );
                $entry['design'] = $this->workspace->isDesignFile( $entry['path'] );
            }
            $entries[] = $entry;
        }
        return array( 'path' => $path, 'entries' => $entries );
    }

    /** Whether a folder can contain something the user may read (design scope: the folders above design files). */
    protected function leadsToReadable( $dir )
    {
        $s = $this->access->summary();
        if ( in_array( expCodeAccess::SCOPE_ALL, $s['read'], true ) )
            return true;
        if ( !in_array( expCodeAccess::SCOPE_DESIGN, $s['read'], true ) )
            return false;
        return $dir === 'design' || $dir === 'extension' || (bool)preg_match( '#^(design(/[^/]+(/(templates|override|stylesheets|javascript|images|fonts)(/.*)?)?)?|extension(/[^/]+(/design(/[^/]+(/(templates|override|stylesheets|javascript|images|fonts)(/.*)?)?)?)?)?)$#', $dir );
    }

    protected function open( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        $abs = $this->workspace->absolute( $path );
        if ( !is_file( $abs ) || !is_readable( $abs ) )
            throw new expCodeException( 404, 'The file does not exist.' );
        $secretFile = $this->secrets->isSecretFile( $path );
        if ( $secretFile )
        {
            if ( !$this->access->allows( 'secrets', $path ) )
                throw new expCodeException( 403, 'This file holds secrets; it needs the secrets policy.' );
            $this->requireFresh();
            self::audit( 'system.code.secret.read', $path );
        }
        $size = (int)filesize( $abs );
        $class = $this->workspace->sizeClass( $size );
        if ( $class === 'huge' )
            return array( 'path' => $path, 'huge' => true, 'size' => $size, 'readOnly' => true, 'readOnlyReason' => 'huge' );
        $raw = (string)file_get_contents( $abs );
        $binary = strpos( substr( $raw, 0, 8000 ), "\0" ) !== false || !mb_check_encoding( $raw, 'UTF-8' );
        if ( $binary )
            return array( 'path' => $path, 'binary' => true, 'size' => $size, 'readOnly' => true, 'readOnlyReason' => 'binary' );
        $masked = $this->secrets->mask( $raw, $path );
        $readOnly = false;
        $reason = '';
        if ( $class === 'large' )
        {
            $readOnly = true;
            $reason = 'large';
        }
        else if ( !$this->access->allows( 'edit', $path ) )
        {
            $readOnly = true;
            $reason = 'policy';
        }
        else if ( !is_writable( $abs ) )
        {
            $readOnly = true;
            $reason = 'managed';
        }
        $hash = hash( 'sha256', $raw );
        $draft = expCodeSchema::exists() ? expCodeDraft::fetchFor( $this->userID(), $path ) : null;
        $overrides = new expCodeOverrides( $this->siteAccess( $request ) );
        return array(
            'path' => $path,
            'content' => $masked['text'],
            'masked' => $masked['count'],
            'hash' => $hash,
            'size' => $size,
            'large' => $class === 'large',
            'language' => expCodeWorkspace::language( $path ),
            'readOnly' => $readOnly,
            'readOnlyReason' => $reason,
            'secretFile' => $secretFile,
            'design' => $this->workspace->isDesignFile( $path ),
            'canPublish' => !$readOnly && $this->access->allows( 'publish', $path ),
            'draft' => $draft ? array( 'content' => (string)$draft->attribute( 'content' ), 'baseHash' => (string)$draft->attribute( 'base_hash' ),
                                       'modified' => (int)$draft->attribute( 'modified' ),
                                       'outdated' => (string)$draft->attribute( 'base_hash' ) !== $hash ) : null,
            'overrides' => $this->workspace->isDesignFile( $path ) ? self::slimRules( $overrides->forFile( $path ) ) : array(),
        );
    }

    protected function find( array $request )
    {
        $query = isset( $request['query'] ) ? (string)$request['query'] : '';
        $paths = array();
        foreach ( $this->workspace->findFiles( $query, 80 ) as $path )
            if ( $this->access->allows( 'read', $path ) )
                $paths[] = $path;
        return array( 'paths' => array_slice( $paths, 0, 50 ) );
    }

    protected function requireTable()
    {
        if ( expCodeSchema::exists() !== true )
            throw new expCodeException( 503, 'The drafts table is missing: run ./console exp:upgrade --apply.' );
    }

    protected function saveDraft( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'edit', $path );
        $this->requireTable();
        $abs = $this->workspace->absolute( $path );
        if ( $this->secrets->isSecretFile( $path ) && !$this->access->allows( 'secrets', $path ) )
            throw new expCodeException( 403, 'This file holds secrets; it needs the secrets policy.' );
        $content = isset( $request['content'] ) ? (string)$request['content'] : '';
        if ( strlen( $content ) > $this->workspace->settings()['large'] )
            throw new expCodeException( 413, 'The draft is too large.' );
        $base = isset( $request['baseHash'] ) ? (string)$request['baseHash'] : ( is_file( $abs ) ? hash_file( 'sha256', $abs ) : '' );
        $draft = expCodeDraft::saveFor( $this->userID(), $path, $content, $base );
        return array( 'saved' => true, 'modified' => (int)$draft->attribute( 'modified' ) );
    }

    protected function discardDraft( array $request )
    {
        $path = $this->path( $request );
        $this->requireTable();
        return array( 'discarded' => expCodeDraft::discardFor( $this->userID(), $path ) );
    }

    protected function drafts()
    {
        if ( expCodeSchema::exists() !== true )
            return array();
        $list = array();
        foreach ( expCodeDraft::listFor( $this->userID() ) as $draft )
        {
            $abs = $this->workspace->root() . '/' . $draft['path'];
            $draft['outdated'] = $draft['base_hash'] !== ( is_file( $abs ) ? hash_file( 'sha256', $abs ) : '' );
            unset( $draft['base_hash'] );
            $list[] = $draft;
        }
        return $list;
    }

    protected function publish( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'edit', $path );
        $this->access->check( 'publish', $path );
        if ( $this->secrets->isSecretFile( $path ) && !$this->access->allows( 'secrets', $path ) )
            throw new expCodeException( 403, 'This file holds secrets; it needs the secrets policy.' );
        $ini = eZINI::instance( 'code.ini' );
        if ( $ini->variable( 'CodeSettings', 'PublishReauth' ) === 'enabled' )
            $this->requireFresh();
        $git = $this->access->has( 'git' );
        $publisher = new expCodePublisher( $this->workspace, $this->secrets );
        try
        {
            $result = $publisher->publish( $path, isset( $request['content'] ) ? (string)$request['content'] : '',
                                           isset( $request['baseHash'] ) ? (string)$request['baseHash'] : '',
                                           array( 'prefix' => $git && isset( $request['prefix'] ) ? (string)$request['prefix'] : '',
                                                  'text' => $git && isset( $request['message'] ) ? (string)$request['message'] : '',
                                                  'author' => $git && isset( $request['author'] ) ? (string)$request['author'] : '',
                                                  'user' => $this->user ) );
        }
        catch ( expCodeException $e )
        {
            throw new expCodeException( $e->status(), $e->getMessage(), $e->payload() + array( 'output' => $publisher->output() ) );
        }
        if ( expCodeSchema::exists() === true )
            expCodeDraft::discardFor( $this->userID(), $path );
        return $result + array( 'output' => $publisher->output() );
    }

    protected function lint( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        $level = isset( $request['level'] ) && $request['level'] === 'strict' ? 'strict' : 'syntax';
        $content = isset( $request['content'] ) ? (string)$request['content'] : '';
        if ( strlen( $content ) > $this->workspace->settings()['large'] )
            return array( 'problems' => array() );
        return array( 'problems' => expCodeLanguage::lint( $path, $content, $level ) );
    }

    protected function definition( array $request )
    {
        $uri = isset( $request['uri'] ) ? (string)$request['uri'] : '';
        if ( preg_match( '#^/?(node|content)/view/[a-z0-9_]+\.tpl$#', $uri ) )
        {
            $o = new expCodeOverrides( $this->siteAccess( $request ) );
            $chain = $o->chain( '/' . ltrim( $uri, '/' ) );
            $file = $chain && $chain['base'] ? preg_replace( '#^\./#', '', $chain['base'] ) : null;
        }
        else
            $file = expCodeLanguage::resolveUri( $uri );
        if ( $file === null )
            throw new expCodeException( 404, 'The template %uri is not found in the design chain.', array( 'uri' => $uri ) );
        return array( 'path' => $file, 'readable' => $this->access->allows( 'read', expCodeWorkspace::normalize( $file ) ) );
    }

    protected function iniSchema( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        return array( 'schema' => expCodeLanguage::iniSchema( basename( $path ) ) );
    }

    protected function whereUsed( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        $result = expCodeLanguage::whereUsed( $this->workspace, $path );
        $result['includes'] = array_values( array_filter( $result['includes'], function ( $i ) { return $this->access->allows( 'read', $i['path'] ); } ) );
        $o = new expCodeOverrides( $this->siteAccess( $request ) );
        $result['rules'] = self::slimRules( $o->forFile( $path ) );
        return $result;
    }

    protected function runtimeErrors( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        return array( 'problems' => expCodeLanguage::runtimeErrors( $path ) );
    }

    protected function format( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        $content = isset( $request['content'] ) ? (string)$request['content'] : '';
        if ( expCodeWorkspace::language( $path ) !== 'exptpl' )
            throw new expCodeException( 400, 'Only templates are formatted on the server.' );
        $catalog = expCodeLanguage::catalog();
        $unit = isset( $request['insertSpaces'] ) && !$request['insertSpaces'] ? "\t" : str_repeat( ' ', max( 1, min( 8, isset( $request['tabSize'] ) ? (int)$request['tabSize'] : 4 ) ) );
        $analyzer = new expCodeTplAnalyzer( array_keys( array_filter( $catalog['functions'] ) ) );
        return array( 'content' => $analyzer->reindent( $content, $unit ) );
    }

    protected function outline( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        $content = isset( $request['content'] ) ? (string)$request['content'] : '';
        if ( expCodeWorkspace::language( $path ) === 'exptpl' )
        {
            $catalog = expCodeLanguage::catalog();
            $analyzer = new expCodeTplAnalyzer( array_keys( array_filter( $catalog['functions'] ) ) );
            $a = $analyzer->analyze( $content );
            return array( 'symbols' => $a['symbols'], 'variables' => $a['variables'], 'includes' => $a['includes'] );
        }
        return array( 'symbols' => array(), 'variables' => array(), 'includes' => array() );
    }

    protected function overrideWizard( array $request, $apply )
    {
        $wizard = new expCodeOverrideWizard( $this->workspace );
        if ( !$apply )
            return $wizard->plan( $request, $this->access );
        $this->access->check( 'publish', 'design/x/override/templates/x.tpl' );
        if ( eZINI::instance( 'code.ini' )->variable( 'CodeSettings', 'PublishReauth' ) === 'enabled' )
            $this->requireFresh();
        return $wizard->apply( $request, $this->access );
    }

    protected function previewUrl( array $request )
    {
        $node = expCodeOverrides::nodeOfUrl( isset( $request['node'] ) ? (string)$request['node'] : '' );
        if ( !$node || !$node->canRead() )
            throw new expCodeException( 404, 'No node found for this address.' );
        $sa = isset( $request['siteAccess'] ) ? (string)$request['siteAccess'] : '';
        if ( !in_array( $sa, expCodeOverrides::siteAccesses(), true ) )
            throw new expCodeException( 400, 'Choose the siteaccess the rule is for.' );
        $language = isset( $request['language'] ) && preg_match( '/^[a-z]{3}-[A-Z]{2}$/', (string)$request['language'] ) ? (string)$request['language'] : '';
        $token = expCodePreview::token( $this->userID(), $sa, $language, (int)$node->attribute( 'node_id' ) );
        $languages = array();
        foreach ( (array)eZContentLanguage::fetchList() as $l )
            $languages[] = (string)$l->attribute( 'locale' );
        return array( 'url' => expCodePreview::url( $sa, $token ), 'node' => array( 'id' => (int)$node->attribute( 'node_id' ), 'name' => (string)$node->attribute( 'name' ) ),
                      'expires' => time() + expCodePreview::TTL, 'languages' => $languages );
    }

    protected function assetInfo( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        if ( $this->secrets->isSecretFile( $path ) )
            throw new expCodeException( 403, 'This file holds secrets; it needs the secrets policy.' );
        $info = expCodeAssets::info( $this->workspace, $path );
        $info['used'] = array_values( array_filter( $info['used'], function ( $u ) { return $this->access->allows( 'read', $u['path'] ); } ) );
        return $info;
    }

    protected function compareBase( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        $o = new expCodeOverrides( $this->siteAccess( $request ) );
        $base = expCodeAssets::baseOf( $o, $path );
        if ( !$base )
            throw new expCodeException( 404, 'This file overrides no template on this siteaccess.' );
        $bPath = expCodeWorkspace::normalize( $base['base'] );
        if ( !$this->access->allows( 'read', $bPath ) )
            throw new expCodeException( 403, 'You do not have access to this file.' );
        $abs = $this->workspace->absolute( $bPath );
        $base['content'] = is_file( $abs ) ? $this->secrets->mask( (string)file_get_contents( $abs ), $bPath )['text'] : '';
        $base['upstream'] = expCodeAssets::upstream( $this->workspace, $path, $bPath );
        return $base;
    }

    protected function tokens( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        if ( substr( $path, -4 ) !== '.css' )
            throw new expCodeException( 400, 'Tokens are read from a stylesheet.' );
        $abs = $this->workspace->absolute( $path );
        if ( !is_file( $abs ) )
            throw new expCodeException( 404, 'The file does not exist.' );
        return array( 'path' => $path, 'tokens' => expCodeAssets::tokens( (string)file_get_contents( $abs ) ) );
    }

    protected function requireGit()
    {
        if ( !$this->access->has( 'git' ) )
            throw new expCodeException( 403, 'The Source Control view needs the git policy.' );
    }

    protected function scmRepos()
    {
        $this->requireGit();
        $scm = new expCodeScm( $this->workspace );
        return array( 'repositories' => array_map( function ( $r ) { unset( $r['top'] ); return $r; }, $scm->repositories() ) );
    }

    protected function scmChanges( array $request )
    {
        $this->requireGit();
        $scm = new expCodeScm( $this->workspace );
        $changes = array_values( array_filter( $scm->changes( isset( $request['repository'] ) ? (string)$request['repository'] : '' ),
            function ( $c ) { return $this->access->allows( 'read', $c['path'] ); } ) );
        return array( 'changes' => $changes );
    }

    protected function scmShow( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        if ( $this->secrets->isSecretFile( $path ) && !$this->access->allows( 'secrets', $path ) )
            throw new expCodeException( 403, 'This file holds secrets; it needs the secrets policy.' );
        $scm = new expCodeScm( $this->workspace );
        $text = $scm->show( $path, isset( $request['rev'] ) ? (string)$request['rev'] : 'HEAD' );
        return array( 'content' => $this->secrets->mask( $text, $path )['text'] );
    }

    protected function scmBlame( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        $scm = new expCodeScm( $this->workspace );
        return array( 'lines' => $scm->blame( $path ) );
    }

    protected function scmCommit( array $request )
    {
        $this->requireGit();
        $paths = array();
        foreach ( isset( $request['paths'] ) ? (array)$request['paths'] : array() as $p )
        {
            $p = expCodeWorkspace::normalize( (string)$p );
            $this->access->check( 'publish', $p );
            $paths[] = $p;
        }
        if ( !$paths )
            throw new expCodeException( 400, 'Choose the files to commit.' );
        if ( eZINI::instance( 'code.ini' )->variable( 'CodeSettings', 'PublishReauth' ) === 'enabled' )
            $this->requireFresh();
        $publisher = new expCodePublisher( $this->workspace, $this->secrets );
        $commits = $publisher->commitAll( $paths, array( 'prefix' => isset( $request['prefix'] ) ? (string)$request['prefix'] : '',
            'text' => isset( $request['message'] ) ? (string)$request['message'] : '', 'author' => isset( $request['author'] ) ? (string)$request['author'] : '',
            'user' => $this->user ) );
        return array( 'commits' => $commits, 'output' => $publisher->output() );
    }

    protected function timeline( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        $scm = new expCodeScm( $this->workspace );
        $items = array();
        foreach ( $scm->log( $path ) as $c )
            $items[] = array( 'kind' => 'commit', 'time' => strtotime( $c['date'] ), 'label' => $c['subject'], 'detail' => $c['commit'] . ' ' . $c['author'], 'rev' => $c['commit'] );
        foreach ( expCodeJournal::backupsOf( $path ) as $b )
            $items[] = array( 'kind' => 'backup', 'time' => $b['time'], 'label' => 'Backup before publish ' . $b['id'], 'detail' => basename( dirname( $b['backup'] ) ),
                              'backup' => $b['backup'] );
        foreach ( expCodeJournal::recent( 50, $path ) as $e )
            $items[] = array( 'kind' => 'publish', 'time' => $e['time'], 'label' => ( $e['name'] !== '' ? $e['name'] : 'Publish' ) . ( $e['reverted'] ? ' (reverted)' : '' ),
                              'detail' => $e['id'], 'journal' => $e['id'] );
        usort( $items, function ( $a, $b ) { return $b['time'] - $a['time']; } );
        return array( 'items' => array_slice( $items, 0, 100 ) );
    }

    protected function changesets()
    {
        $sets = expCodeJournal::changesets( $this->userID() );
        $drafts = array_column( $this->drafts(), null, 'path' );
        $out = array();
        foreach ( $sets as $name => $paths )
            $out[] = array( 'name' => (string)$name, 'paths' => array_values( array_filter( $paths, function ( $p ) use ( $drafts ) { return isset( $drafts[$p] ); } ) ) );
        return array( 'changesets' => $out, 'journal' => $this->journalVisible( expCodeJournal::recent( 20 ) ) );
    }

    protected function journalVisible( array $entries )
    {
        $out = array();
        foreach ( $entries as $e )
        {
            $paths = array_column( $e['files'], 'path' );
            if ( array_filter( $paths, function ( $p ) { return !$this->access->allows( 'read', $p ); } ) )
                continue;
            $out[] = array( 'id' => $e['id'], 'name' => $e['name'], 'time' => $e['time'], 'paths' => $paths, 'reverted' => $e['reverted'],
                            'commits' => array_column( $e['commits'], 'commit' ) );
        }
        return $out;
    }

    protected function assignChangeset( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'edit', $path );
        expCodeJournal::assign( $this->userID(), $path, isset( $request['name'] ) ? trim( (string)$request['name'] ) : '' );
        return $this->changesets();
    }

    protected function publishChangeset( array $request )
    {
        $name = isset( $request['name'] ) ? (string)$request['name'] : '';
        $sets = expCodeJournal::changesets( $this->userID() );
        if ( !isset( $sets[$name] ) )
            throw new expCodeException( 404, 'The changeset does not exist.' );
        $this->requireTable();
        $items = array();
        foreach ( $sets[$name] as $path )
        {
            $this->access->check( 'edit', $path );
            $this->access->check( 'publish', $path );
            if ( $this->secrets->isSecretFile( $path ) && !$this->access->allows( 'secrets', $path ) )
                throw new expCodeException( 403, 'This file holds secrets; it needs the secrets policy.' );
            $draft = expCodeDraft::fetchFor( $this->userID(), $path );
            if ( $draft )
                $items[] = array( 'path' => $path, 'content' => (string)$draft->attribute( 'content' ), 'baseHash' => (string)$draft->attribute( 'base_hash' ) );
        }
        if ( !$items )
            throw new expCodeException( 400, 'The changeset has no drafts.' );
        if ( eZINI::instance( 'code.ini' )->variable( 'CodeSettings', 'PublishReauth' ) === 'enabled' )
            $this->requireFresh();
        $git = $this->access->has( 'git' );
        $publisher = new expCodePublisher( $this->workspace, $this->secrets );
        try
        {
            $entry = $publisher->publishMany( $items, array( 'prefix' => $git && isset( $request['prefix'] ) ? (string)$request['prefix'] : '',
                'text' => $git && isset( $request['message'] ) && $request['message'] !== '' ? (string)$request['message'] : $name,
                'author' => $git && isset( $request['author'] ) ? (string)$request['author'] : '', 'user' => $this->user ), $name );
        }
        catch ( expCodeException $e )
        {
            throw new expCodeException( $e->status(), $e->getMessage(), $e->payload() + array( 'output' => $publisher->output() ) );
        }
        foreach ( $items as $it )
            expCodeDraft::discardFor( $this->userID(), $it['path'] );
        unset( $sets[$name] );
        expCodeJournal::saveChangesets( $this->userID(), $sets );
        return array( 'entry' => $entry['id'], 'files' => array_column( $entry['files'], 'path' ), 'output' => $publisher->output() );
    }

    protected function revertEntry( array $request )
    {
        $entry = expCodeJournal::load( isset( $request['id'] ) ? (string)$request['id'] : '' );
        if ( !$entry )
            throw new expCodeException( 404, 'The change does not exist.' );
        foreach ( $entry['files'] as $f )
            $this->access->check( 'publish', $f['path'] );
        if ( eZINI::instance( 'code.ini' )->variable( 'CodeSettings', 'PublishReauth' ) === 'enabled' )
            $this->requireFresh();
        $publisher = new expCodePublisher( $this->workspace, $this->secrets );
        try
        {
            $r = $publisher->revert( $entry, array( 'user' => $this->user ), !empty( $request['force'] ) );
        }
        catch ( expCodeException $e )
        {
            throw new expCodeException( $e->status(), $e->getMessage(), $e->payload() + array( 'output' => $publisher->output() ) );
        }
        return array( 'entry' => $r['id'], 'output' => $publisher->output() );
    }

    protected function backupRead( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        $backup = isset( $request['backup'] ) ? (string)$request['backup'] : '';
        if ( substr( $backup, -strlen( '/' . $path ) ) !== '/' . $path )
            throw new expCodeException( 400, 'The backup is not one of this file.' );
        return array( 'content' => $this->secrets->mask( expCodeJournal::readBackup( $backup ), $path )['text'] );
    }

    protected function restoreBackup( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'edit', $path );
        $this->requireTable();
        $backup = isset( $request['backup'] ) ? (string)$request['backup'] : '';
        if ( substr( $backup, -strlen( '/' . $path ) ) !== '/' . $path )
            throw new expCodeException( 400, 'The backup is not one of this file.' );
        $content = expCodeJournal::readBackup( $backup );
        $abs = $this->workspace->absolute( $path );
        $base = is_file( $abs ) ? hash_file( 'sha256', $abs ) : '';
        expCodeDraft::saveFor( $this->userID(), $path, $this->secrets->mask( $content, $path )['text'], $base );
        return array( 'restored' => true, 'path' => $path );
    }

    protected function deletedFiles()
    {
        $out = array();
        foreach ( expCodeJournal::deletedFiles( $this->workspace ) as $d )
            if ( $this->access->allows( 'read', $d['path'] ) )
                $out[] = $d;
        return array( 'files' => $out );
    }

    protected function searcher()
    {
        return new expCodeSearch( $this->workspace, $this->secrets, function ( $p ) {
            return $this->access->allows( 'read', $p ) && ( !$this->secrets->isSecretFile( $p ) || $this->access->allows( 'secrets', $p ) );
        } );
    }

    protected function search( array $request )
    {
        return $this->searcher()->search( $request );
    }

    protected function replace( array $request )
    {
        $this->requireTable();
        $name = isset( $request['changeset'] ) && trim( (string)$request['changeset'] ) !== '' ? trim( (string)$request['changeset'] ) : 'Replace ' . substr( (string)$request['query'], 0, 40 );
        // the files of the search shown (no second search), else a search now
        $only = isset( $request['paths'] ) && is_array( $request['paths'] ) ? array_values( array_map( 'strval', $request['paths'] ) ) : null;
        $result = $only !== null ? array( 'files' => array_map( function ( $p ) { return array( 'path' => expCodeWorkspace::normalize( $p ) ); }, $only ), 'complete' => true )
                                 : $this->searcher()->search( array( 'max' => 5000 ) + $request );
        $re = expCodeSearch::pattern( $request['query'], !empty( $request['regex'] ), !empty( $request['case'] ), !empty( $request['word'] ) );
        $files = 0;
        $count = 0;
        foreach ( $result['files'] as $f )
        {
            $path = $f['path'];
            if ( !$this->access->allows( 'edit', $path ) || ( $this->secrets->isSecretFile( $path ) && !$this->access->allows( 'secrets', $path ) ) )
                continue;
            $abs = $this->workspace->absolute( $path );
            if ( !is_file( $abs ) )
                continue;
            $raw = (string)file_get_contents( $abs );
            $draft = expCodeDraft::fetchFor( $this->userID(), $path );
            $text = $draft ? (string)$draft->attribute( 'content' ) : $this->secrets->mask( $raw, $path )['text'];
            $base = $draft ? (string)$draft->attribute( 'base_hash' ) : hash( 'sha256', $raw );
            $r = expCodeSearch::replaceIn( $text, $re, isset( $request['replacement'] ) ? (string)$request['replacement'] : '', !empty( $request['regex'] ) );
            if ( !$r['count'] )
                continue;
            expCodeDraft::saveFor( $this->userID(), $path, $r['text'], $base );
            expCodeJournal::assign( $this->userID(), $path, $name );
            $files++;
            $count += $r['count'];
        }
        return array( 'files' => $files, 'replacements' => $count, 'changeset' => $name, 'complete' => $result['complete'] );
    }

    protected function readChunk( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        if ( $this->secrets->isSecretFile( $path ) )
            throw new expCodeException( 403, 'This file holds secrets; it needs the secrets policy.' );
        $abs = $this->workspace->absolute( $path );
        if ( !is_file( $abs ) )
            throw new expCodeException( 404, 'The file does not exist.' );
        $size = (int)filesize( $abs );
        $page = 1048576;
        $offset = max( 0, (int)( isset( $request['offset'] ) ? $request['offset'] : 0 ) );
        $offset = min( $offset, max( 0, $size - 1 ) );
        $fh = fopen( $abs, 'rb' );
        fseek( $fh, $offset );
        $chunk = (string)fread( $fh, $page );
        fclose( $fh );
        // whole lines only
        if ( $offset > 0 && ( $nl = strpos( $chunk, "\n" ) ) !== false )
        {
            $offset += $nl + 1;
            $chunk = substr( $chunk, $nl + 1 );
        }
        if ( $offset + strlen( $chunk ) < $size && ( $last = strrpos( $chunk, "\n" ) ) !== false )
            $chunk = substr( $chunk, 0, $last + 1 );
        $chunk = mb_convert_encoding( $chunk, 'UTF-8', 'UTF-8' );
        return array( 'path' => $path, 'size' => $size, 'offset' => $offset, 'length' => strlen( $chunk ), 'content' => $this->secrets->mask( $chunk, $path )['text'] );
    }

    protected function siteAccess( array $request )
    {
        $sa = isset( $request['siteAccess'] ) ? (string)$request['siteAccess'] : '';
        return $sa !== '' && in_array( $sa, expCodeOverrides::siteAccesses(), true ) ? $sa : false;
    }

    protected function overrides( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        $o = new expCodeOverrides( $this->siteAccess( $request ) );
        return array( 'path' => $path, 'places' => self::slimRules( $o->forFile( $path ) ) );
    }

    protected function sources( array $request )
    {
        $o = new expCodeOverrides( $this->siteAccess( $request ) );
        $source = isset( $request['source'] ) ? (string)$request['source'] : '';
        if ( $source !== '' )
            return array( 'chain' => $o->chain( $source ) );
        return array( 'sources' => $o->sources( isset( $request['filter'] ) ? (string)$request['filter'] : '' ) );
    }

    protected function resolveUrl( array $request )
    {
        $node = expCodeOverrides::nodeOfUrl( isset( $request['url'] ) ? (string)$request['url'] : '' );
        if ( !$node || !$node->canRead() )
            throw new expCodeException( 404, 'No node found for this address.' );
        $view = isset( $request['view'] ) ? (string)$request['view'] : 'full';
        $o = new expCodeOverrides( $this->siteAccess( $request ) );
        $win = $o->winning( expCodeOverrides::keysOfNode( $node, $view ), $view );
        $win['node'] = array( 'id' => (int)$node->attribute( 'node_id' ), 'name' => (string)$node->attribute( 'name' ) );
        $win['readable'] = $win['file'] !== false && $this->access->allows( 'read', expCodeWorkspace::normalize( $win['file'] ) );
        return $win;
    }

    protected function saveSettings( array $request )
    {
        $which = isset( $request['which'] ) && $request['which'] === 'keybindings' ? 'keybindings' : 'settings';
        expCodeUserSettings::store( $which, isset( $request['text'] ) ? (string)$request['text'] : '' );
        return array( 'saved' => true, 'settings' => expCodeUserSettings::effective() );
    }

    protected function reveal( array $request )
    {
        $path = $this->path( $request );
        $this->access->check( 'read', $path );
        if ( !$this->access->allows( 'secrets', $path ) )
            throw new expCodeException( 403, 'Revealing a secret needs the secrets policy.' );
        $this->requireFresh();
        $abs = $this->workspace->absolute( $path );
        if ( !is_file( $abs ) )
            throw new expCodeException( 404, 'The file does not exist.' );
        $line = isset( $request['line'] ) ? (int)$request['line'] : 0;
        $found = $this->secrets->reveal( (string)file_get_contents( $abs ), $path, $line );
        self::audit( 'system.code.secret.reveal', $path, array( 'line' => $line, 'key' => $found['key'] ) );
        return $found;
    }

    /**
     * "Verify it's you" for the API: 403 reauth_required with the address of the page that asks (visual/codereauth).
     *
     * @throws expCodeException
     */
    protected function requireFresh()
    {
        if ( !class_exists( 'expReauth' ) )
            return;
        $settings = expReauth::settings();
        $group = (string)eZINI::instance( 'code.ini' )->variable( 'CodeSettings', 'ReauthGroup' );
        if ( empty( $settings['enabled'] ) || !isset( $settings['groups'][$group] ) || empty( $settings['groups'][$group]['enabled'] ) )
            return;
        if ( expReauth::isFresh( $this->user ) )
            return;
        $url = '/visual/codereauth';
        eZURI::transformURI( $url );
        throw new expCodeException( 403, "Verify it's you first.", array( 'error' => 'reauth_required', 'url' => $url ) );
    }

    protected static function slimRules( array $places )
    {
        foreach ( $places as &$place )
            if ( isset( $place['chain']['rules'] ) )
                foreach ( $place['chain']['rules'] as &$rule )
                    unset( $rule['file_raw'] );
        return $places;
    }

    protected static function audit( $event, $path, array $extra = array() )
    {
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( $event, array( 'object' => array( 'type' => 'file', 'id' => $path ), 'verb' => 'read', 'source' => 'exp_code' ) + $extra );
    }

    /**
     * Sends a JSON answer and ends the request (outside any try: eZExecution::cleanExit() ends a Velocity request
     * with an exception of its own).
     *
     * @param int $status
     * @param array $data
     */
    public static function send( $status, array $data )
    {
        if ( $status !== 200 && function_exists( 'http_response_code' ) )
            http_response_code( $status );
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Cache-Control: no-store, private' );
        header( 'X-Content-Type-Options: nosniff' );
        if ( class_exists( 'eZDebug' ) )
            eZDebug::updateSettings( array( 'debug-enabled' => false ) );
        echo json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE );
        eZExecution::cleanExit();
    }

    /**
     * Whether the request carries the session's form token (ezformtoken), when that extension is on.
     *
     * @param string $token
     * @return bool
     */
    public static function tokenMatches( $token )
    {
        if ( class_exists( 'ezxFormToken' ) && in_array( 'ezformtoken', eZExtension::activeExtensions(), true )
             && ( !method_exists( 'ezxFormToken', 'isEnabled' ) || ezxFormToken::isEnabled() ) )
            return is_string( $token ) && $token !== '' && hash_equals( (string)ezxFormToken::getToken(), $token );
        return true;
    }

    /** @return string the session's form token, "" without ezformtoken */
    public static function token()
    {
        if ( class_exists( 'ezxFormToken' ) && in_array( 'ezformtoken', eZExtension::activeExtensions(), true ) )
            return (string)ezxFormToken::getToken();
        return '';
    }
}
