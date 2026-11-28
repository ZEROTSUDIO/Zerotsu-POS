import fs from 'node:fs';
import path from 'node:path';
import { compile, optimize } from '@tailwindcss/node';
import { Scanner } from '@tailwindcss/oxide';

const root = process.cwd();
const inputPath = path.join(root, 'resources/css/pos.css');
const outputPath = path.join(root, 'public/css/pos-tailwind.css');

const css = fs.readFileSync(inputPath, 'utf8');
const compiled = await compile(css, {
    base: path.dirname(inputPath),
    from: inputPath,
    onDependency: () => {},
});

const scanner = new Scanner({ sources: compiled.sources });
const rawCss = compiled.build(scanner.scan());
const { code } = optimize(rawCss, { file: outputPath, minify: true });

fs.mkdirSync(path.dirname(outputPath), { recursive: true });
fs.writeFileSync(outputPath, code, 'utf8');

console.log(`Built ${outputPath} (${Buffer.byteLength(code, 'utf8')} bytes)`);
