<?php

/* ==============================================================
 *
 * Haskell (GHC compiler)
 *
 * ==============================================================
 *
 * @copyright  2024 CodeRunner Contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace Jobe;

class HaskellTask extends LanguageTask
{
    public function __construct($filename, $input, $params)
    {
        parent::__construct($filename, $input, $params);
        // GHC compilation is slow; allow more CPU time than the default.
        $this->default_params['cputime'] = 15;
        $this->default_params['memorylimit'] = 500;
        // Suppress all warnings so cmpinfo is non-empty only on actual errors.
        $this->default_params['compileargs'] = ['-w'];
    }

    public static function getVersionCommand()
    {
        return ['ghc --version', '/version ([0-9.]+)/'];
    }

    public function compile()
    {
        $src = basename($this->sourceFileName);
        // GHC only recognises .hs and .lhs; rename if CodeRunner sent __tester__.haskell.
        $ext = pathinfo($src, PATHINFO_EXTENSION);
        if ($ext !== 'hs' && $ext !== 'lhs') {
            $newSrc = pathinfo($src, PATHINFO_FILENAME) . '.hs';
            rename($this->workdir . '/' . $src, $this->workdir . '/' . $newSrc);
            $src = $newSrc;
        }
        $this->executableFileName = 'prog';
        $compileargs = implode(' ', $this->getParam('compileargs'));
        $linkargs = implode(' ', $this->getParam('linkargs'));
        $cmd = "ghc -o prog $compileargs $src $linkargs";
        list($output, $this->cmpinfo) = $this->runInSandbox($cmd);
        // GHC writes progress to stdout and errors to stderr.
        // If stderr is empty but stdout has content (unusual error path), surface it.
        if (empty($this->cmpinfo) && !empty($output) && !file_exists($this->workdir . '/prog')) {
            $this->cmpinfo = $output;
        }
    }

    public function defaultFileName($sourcecode)
    {
        return 'prog.hs';
    }

    public function getExecutablePath()
    {
        return './prog';
    }

    public function getTargetFile()
    {
        return '';
    }
}
