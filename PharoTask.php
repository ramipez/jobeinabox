<?php

namespace Jobe;

class PharoTask extends LanguageTask
{
    private static $pharoDir = '/opt/pharo';

    public function __construct($filename, $input, $params)
    {
        parent::__construct($filename, $input, $params);
        $this->default_params['cputime']      = 30;  // Pharo VM startup is slow
        $this->default_params['memorylimit']  = 500;
        // interpreterargs are unused — run_pharo.sh hardcodes the eval command.
        $this->default_params['interpreterargs'] = [];
    }

    public static function getVersionCommand()
    {
        $dir = self::$pharoDir;
        // Apache unsets HOME; Pharo requires it to be set (uses it for ~/.config/pharo/).
        return [
            "HOME=/tmp $dir/pharo --headless $dir/Pharo.image eval 'Smalltalk version' 2>&1",
            '/Pharo([0-9.]+)/'
        ];
    }

    public function compile()
    {
        $src = self::$pharoDir;
        copy("$src/Pharo.image",   $this->workdir . '/Pharo.image');
        copy("$src/Pharo.changes", $this->workdir . '/Pharo.changes');
        // PHP copy() creates files owned by www-data. The sandbox runs code as
        // jobe00–jobe15 (different UID), which only gets "other" (read-only) permissions.
        // We use eval mode (see run_pharo.sh) which does NOT write to Pharo.image, so we
        // only need Pharo.changes to be writable. Pharo.image must NOT be chmod'd here:
        // runguard sets RLIMIT_FSIZE = 20 MB, and Pharo.image is ~59 MB — any write to
        // position >= 20 MB would trigger SIGXFSZ → Pharo's signal handler calls
        // StartupUIManager>>inform: → headless semaphore deadlock.
        chmod($this->workdir . '/Pharo.changes', 0666);

        // SourceFileArray startUp: looks for the .sources file next to the image.
        // Without it, it calls MorphicUIManager inform: → modal dialog → headless deadlock.
        foreach (glob("$src/*.sources") ?: [] as $f) {
            symlink($f, $this->workdir . '/' . basename($f));
        }

        // Use eval mode with fileIn: instead of st mode.  The st mode runs
        // SessionManager startup: which has multiple handlers that call
        // StartupUIManager>>inform: when they can't write required files, causing
        // a headless semaphore deadlock.  eval mode skips those handlers entirely
        // (confirmed: getVersionCommand uses eval mode without issues).
        // HOME=$(pwd) gives each run its own .config dir, avoiding GlobalIdentifier
        // STON file-lock contention when multiple runs share HOME=/tmp.
        // Pharo's unhandled-exception output includes ANSI colour codes.  Strip
        // them from stderr before Jobe/Moodle shows them to the student.
        $sf      = basename($this->sourceFileName);
        $wrapper = $this->workdir . '/run_pharo.sh';
        file_put_contents($wrapper,
            "#!/bin/bash\n" .
            "export HOME=\"\$(pwd)\"\n" .
            "/opt/pharo/pharo --headless ./Pharo.image eval \"'$sf' asFileReference fileIn\"" .
            " 2> >(sed 's/\\x1b\\[[0-9;]*[mK]//g' >&2)\n"
        );
        chmod($wrapper, 0755);

        $this->executableFileName = $this->sourceFileName;
    }

    public function defaultFileName($sourcecode) { return 'prog.st'; }

    public function getExecutablePath() { return $this->workdir . '/run_pharo.sh'; }
    public function getTargetFile()     { return $this->sourceFileName; }
}
