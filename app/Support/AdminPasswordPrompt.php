<?php

namespace App\Support;

use Illuminate\Console\Command;

final class AdminPasswordPrompt
{
    public static function ask(Command $command): ?string
    {
        $password = self::read($command, 'Choose a new password (at least 12 characters, maximum 72 bytes)');
        if (blank($password) || mb_strlen($password) < 12 || strlen($password) > 72) {
            $command->error('Use at least 12 characters and no more than 72 bytes.');

            return null;
        }
        if ($password !== self::read($command, 'Confirm password')) {
            $command->error('Passwords do not match.');

            return null;
        }

        return $password;
    }

    private static function read(Command $command, string $question): ?string
    {
        if (! windows_os() || app()->runningUnitTests() || ! defined('STDIN') || ! stream_isatty(STDIN)
            || $command->option('no-interaction') || ! function_exists('proc_open')) {
            return $command->secret($question, false);
        }

        // Read-Host draws asterisks in the Windows console. Only the private pipe receives the input.
        $powershell = getenv('SystemRoot').'\System32\WindowsPowerShell\v1.0\powershell.exe';
        $script = <<<'PS'
            $ErrorActionPreference = 'Stop'
            if (![Console]::IsOutputRedirected) { exit 1 }
            $secret = Read-Host -AsSecureString
            $bytes = [Text.Encoding]::UTF8.GetBytes([Net.NetworkCredential]::new('', $secret).Password)
            [Console]::OpenStandardOutput().Write($bytes, 0, $bytes.Length)
            PS;

        $command->getOutput()->write($question.' > ');
        $process = proc_open([$powershell, '-NoProfile', '-Command', $script], [STDIN, ['pipe', 'w'], STDERR], $pipes);
        if (! is_resource($process)) {
            $command->fail('Could not open the Windows password prompt.');
        }
        $password = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        if (proc_close($process) !== 0 || $password === false) {
            $command->fail('Password entry cancelled or unavailable.');
        }

        return $password;
    }
}
