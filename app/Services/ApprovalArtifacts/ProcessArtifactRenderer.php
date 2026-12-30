<?php

namespace App\Services\ApprovalArtifacts;

use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use RuntimeException;

final class ProcessArtifactRenderer implements ArtifactRenderer
{
    private function executable(string $key): string
    {
        $path = config('approval-artifacts.'.$key);
        if (! is_string($path) || ! preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~', $path) || ! is_file($path)) {
            throw new RuntimeException('Artifact renderer configuration unavailable: '.$key);
        }
        return $path;
    }

    public function assertConfigured(): void
    {
        if (! function_exists('proc_open')) { throw new RuntimeException('proc_open required.'); }
        $mode = config('approval-artifacts.mode');
        if ($mode === 'local-qa' && app()->environment('local', 'testing')) {
            $db = DB::connection();
            $memory = app()->environment('testing') && $db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:';

            $mysqlIdentity = $db->getDriverName() === 'mysql'
                && $db->getConfig('host') === '127.0.0.1'
                && (int) $db->getConfig('port') === 3306
                && $db->selectOne('SELECT CURRENT_USER() AS account')->account === 'sipanda_test@127.0.0.1';

            $db03 = $mysqlIdentity && $db->getDatabaseName() === 'sipanda_testing';

            $ft02b = $mysqlIdentity
                && app()->environment('testing')
                && getenv('SIPANDA_MYSQL_INTEGRATION') === '1'
                && $db->getDatabaseName() === 'sipanda_ft02b_testing';

            if (! $memory && ! $db03 && ! $ft02b) {
                throw new RuntimeException('local-qa renderer requires isolated synthetic test database.');
            }
            $this->executable('python');
            $this->executable('soffice');
            $this->executable('font');
            if (! is_file(base_path('scripts/approval-artifacts/render.py'))) { throw new RuntimeException('Renderer source missing.'); }
            return;
        }
        if ($mode === 'sandbox') {
            $this->executable('sandbox_wrapper');
            return;
        }
        throw new RuntimeException('Artifact renderer disabled. Configure local-qa for synthetic QA or a hardened sandbox wrapper.');
    }

    public function render(string $directory): void
    {
        $this->assertConfigured();
        // Symfony Process otherwise inherits the PHP process environment. Explicitly
        // remove inherited keys, including any DB credentials, API keys and app key.
        $env = [];
        $all = getenv();
        foreach (array_keys(is_array($all) ? $all : []) as $key) { $env[$key] = false; }
        foreach (array_keys($_ENV + $_SERVER) as $key) { $env[$key] = false; }
        foreach (['SystemRoot','WINDIR','COMSPEC','PATH','PATHEXT','LANG','LC_ALL'] as $key) {
            $value = getenv($key);
            if (is_string($value)) { $env[$key] = $value; }
        }
        foreach (['TEMP','TMP','TMPDIR','HOME','USERPROFILE','APPDATA','LOCALAPPDATA','XDG_CACHE_HOME','XDG_CONFIG_HOME'] as $key) {
            $env[$key] = $directory;
        }
        $env['PYTHONNOUSERSITE'] = '1';
        if (config('approval-artifacts.mode') === 'local-qa') {
            $command = [$this->executable('python'), '-I', base_path('scripts/approval-artifacts/render.py'),
                '--soffice', $this->executable('soffice'), '--font', $this->executable('font')];
        } else {
            // Deployment-owned wrapper must map only the attempt directory, deny
            // egress/credentials, and enforce tree CPU/RAM/disk/process limits.
            $command = [$this->executable('sandbox_wrapper'), $directory];
        }
        $process = new Process($command, $directory, $env, null, 180);
        $process->disableOutput(); // Do not ingest unbounded or sensitive converter output.
        try {
            if ($process->run() !== 0) { throw new ArtifactFailure('render_failed'); }
        } catch (ProcessTimedOutException) {
            throw new ArtifactFailure('render_timeout');
        }
    }
}
