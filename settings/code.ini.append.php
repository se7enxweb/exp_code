<?php /* #?ini charset="utf-8"?

# Exponential Code: the code and template workbench at visual/code, visual/templatelist and visual/templateedit.
# Guide: extension/exp_code/doc/eng-US/exponential-code.md

[CodeSettings]
# The folders the explorer shows as workspace roots: id;label;path (relative to the installation). A root whose path
# is missing is left out. Extensions with a design folder are added as roots of their own:
# ExtensionRoots=active (the active extensions), all (every extension folder) or disabled.
Roots[]
Roots[]=design;Kernel designs;design
Roots[]=settings;Settings;settings
Roots[]=installation;Installation;.
ExtensionRoots=active

# Never shown, opened or written, under any root (first path segment or any segment, see the guide)
ExcludedPaths[]
ExcludedPaths[]=vendor
ExcludedPaths[]=var
ExcludedPaths[]=node_modules
ExcludedSegments[]
ExcludedSegments[]=.git
ExcludedSegments[]=.svn

# Files above this size (bytes) open read-only without highlighting; above HugeFileSize they do not open
LargeFileSize=2097152
HugeFileSize=20971520

# Where publish keeps the previous version of a file, below var/<site>/ (one folder per publish)
BackupDirectory=code/backup

# A git commit in the file's own repository after a publish: enabled | disabled
GitCommit=enabled
# The author when the user does not choose one: user (the signed-in user) | installation (GitAuthorName/Email)
GitAuthor=user
GitAuthorName=Exponential Code
GitAuthorEmail=code@localhost
# The first word of a commit message (the house prefixes)
CommitPrefixes[]
CommitPrefixes[]=Updated:
CommitPrefixes[]=Added:
CommitPrefixes[]=Removed:
CommitPrefixes[]=Renamed:

# After a published PHP or INI file: run DeployCommand (no shell; "php" is this installation's PHP command line),
# its PASS/FAIL lines shown in Output: enabled | disabled. A new PHP file in a classes folder always regenerates
# the autoloads.
DeployAfterPublish=disabled
DeployCommand[]
DeployCommand[]=php
DeployCommand[]=bin/php/console
DeployCommand[]=exp:velocity
DeployCommand[]=deploy
DeployCommand[]=--no-fpm
DeployCommand[]=--no-velocity

# A publish asks "Verify it's you" first (the reauth group named here): enabled | disabled
PublishReauth=enabled
ReauthGroup=system

# The installation defaults of the per-user settings.json (the user's own values win)
DefaultTheme=auto
DefaultFontSize=13
DefaultTabSize=4
DefaultWordWrap=off
DefaultMinimap=enabled

[SecretSettings]
# Files whose secret values are masked: open read-only and masked without the secrets policy; with it, after
# "Verify it's you", unmasked. Regular expressions on the path relative to the installation.
SecretFiles[]
SecretFiles[]=#^settings/override/#
SecretFiles[]=#^settings/siteaccess/[^/]+/[^/]+\.ini\.append\.php$#
SecretFiles[]=#^config(\.cluster)?\.php$#
SecretFiles[]=#^\.env(\..+)?$#
SecretFiles[]=#^extension/[^/]+/settings/override/#
# A setting, define() or environment variable whose name matches this pattern holds a secret (case-insensitive)
SecretKeyPattern=(pass(word|wd)?|secret|token|api_?key|private_?key|client_?secret|salt|dsn|credential)

[DesignScope]
# What the limitation Scope=design of the policies allows: paths matching one of these patterns
# (regular expressions on the path relative to the installation)
Patterns[]
Patterns[]=#^design/[^/]+/(templates|override/templates|stylesheets|javascript|images|fonts)/#
Patterns[]=#^extension/[^/]+/design/[^/]+/(templates|override/templates|stylesheets|javascript|images|fonts)/#

*/ ?>
