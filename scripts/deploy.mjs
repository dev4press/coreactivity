import {spawnSync} from 'node:child_process';
import {existsSync, readFileSync, renameSync, rmSync} from 'node:fs';
import {randomUUID} from 'node:crypto';
import {basename, dirname, join} from 'node:path';
import {fileURLToPath} from 'node:url';

const pluginDirectory = fileURLToPath(new URL('..', import.meta.url));
const slug = basename(pluginDirectory);
const pluginsDirectory = dirname(join(pluginDirectory, '.'));
const pluginHeader = readFileSync(join(pluginDirectory, slug + '.php')).subarray(0, 8192).toString();
const version = pluginHeader.match(/^[ \t/*#@]*Version:[ \t]*([\w.+-]+)[ \t]*\r?$/mi)?.[1];

if (!version) {
    throw new Error('Could not read the version from ' + slug + '.php');
}

const excludedDirectories = [
    '.git',
    'node_modules',
    'docs',
    'scripts',
    'src'
];
const excludedFiles = [
    '.gitignore',
    'composer.lock',
    'composer.json',
    'package.json',
    'package-lock.json',
    'eslint.config.js',
    'stylelint.config.js',
    'webpack.config.js',
];
const exclusions = [...excludedDirectories, ...excludedFiles].map(name => '-x' + join(slug, name));

const installedWinRAR = join(process.env.ProgramFiles || 'C:/Program Files', 'WinRAR', 'WinRAR.exe');
const winRAR = process.env.WINRAR_PATH || (existsSync(installedWinRAR) ? installedWinRAR : 'WinRAR.exe');
const archive = join(pluginsDirectory, slug + '.' + version + '.zip');
const temporaryArchive = join(pluginsDirectory, '.' + slug + '-' + randomUUID() + '.zip');

try {
    const result = spawnSync(winRAR, ['a', '-afzip', '-m5', '-cfg-', '-ibck', '-inul',
        ...exclusions, temporaryArchive, slug], {cwd: pluginsDirectory});

    if (result.error) {
        throw new Error('Could not start WinRAR. Set WINRAR_PATH to WinRAR.exe.', {cause: result.error});
    }
    if (result.status !== 0) {
        throw new Error('WinRAR failed with exit code ' + result.status);
    }

    renameSync(temporaryArchive, archive);
    console.log('Created ' + archive);
} finally {
    rmSync(temporaryArchive, {force: true});
}
