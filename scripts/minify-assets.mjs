// Elle yazılan public JS dosyalarının küçültülmüş (.min.js) kopyalarını üretir.
// Kaynak dosyalar olduğu gibi kalır; layout, .min.js kaynaktan eskiyse otomatik olarak kaynağı kullanır.
// Kullanım: npm run minify
import { readFile, writeFile } from 'node:fs/promises';
import { minify } from 'terser';

const files = [
    'public/assets/js/app.js',
    'public/assets/js/init.js',
    'public/assets/redesign/redesign.js',
];

for (const file of files) {
    const source = await readFile(file, 'utf8');
    const result = await minify(source, {
        ecma: 2020,
        compress: { passes: 2 },
        mangle: { toplevel: false }, // global fonksiyon/değişken adları (onclick vb.) korunur
        format: { comments: false },
    });
    const target = file.replace(/\.js$/, '.min.js');
    await writeFile(target, result.code);
    console.log(`${file}: ${(source.length / 1024).toFixed(1)} KiB -> ${(result.code.length / 1024).toFixed(1)} KiB`);
}
