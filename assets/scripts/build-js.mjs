/**
 * Builds src/**\/*.ts into dist/ for AssetMapper consumption, one output per source file: import
 * specifiers ship verbatim to the browser (relative imports carry .js; bare specifiers resolve
 * through the consuming app's importmap, where each package declares the libraries it imports
 * under its package.json's symfony.importmap).
 *
 * A workspace whose package.json declares "types" also gets the declarations of that entry and of
 * every module it reaches, emitted with stripInternal, so an @internal export never reaches them.
 *
 * Usage: node scripts/build-js.mjs [--watch]
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import * as esbuild from 'esbuild';
import ts from 'typescript';

const here = path.dirname(fileURLToPath(import.meta.url));
const root = path.join(here, '..');
const srcDir = path.join(root, 'src');
const distDir = path.join(root, 'dist');
const watch = process.argv.includes('--watch');

const entries = fs
    .readdirSync(srcDir, { recursive: true })
    .filter((file) => file.endsWith('.ts'))
    .map((file) => path.join(srcDir, file))
    .sort();

const options = {
    entryPoints: entries,
    outdir: distDir,
    outbase: srcDir,
    format: 'esm',
    sourcemap: watch ? 'inline' : 'linked',
};

function emitDeclarations() {
    const { types } = JSON.parse(fs.readFileSync(path.join(root, 'package.json'), 'utf8'));

    if (types === undefined) {
        return;
    }

    const entry = path.join(root, types.replace(/^(\.\/)?dist\//, 'src/').replace(/\.d\.ts$/, '.ts'));
    const configPath = path.join(root, 'tsconfig.json');
    const config = ts.getParsedCommandLineOfConfigFile(configPath, {}, {
        ...ts.sys,
        onUnRecoverableConfigFileDiagnostic: (diagnostic) => {
            throw new Error(ts.flattenDiagnosticMessageText(diagnostic.messageText, '\n'));
        },
    });

    if (config === undefined) {
        throw new Error(`Cannot read ${configPath}.`);
    }

    const program = ts.createProgram([entry], {
        ...config.options,
        noEmit: false,
        declaration: true,
        emitDeclarationOnly: true,
        stripInternal: true,
        rootDir: srcDir,
        outDir: distDir,
    });
    const { diagnostics } = program.emit();
    const errors = [...ts.getPreEmitDiagnostics(program), ...diagnostics];

    if (errors.length > 0) {
        throw new Error(ts.formatDiagnostics(errors, { getCanonicalFileName: (file) => file, getCurrentDirectory: () => root, getNewLine: () => '\n' }));
    }
}

if (watch) {
    const context = await esbuild.context(options);
    await context.watch();
    console.log(`[build-js] watching ${entries.length} entries`);
} else {
    await esbuild.build(options);
    emitDeclarations();
}
