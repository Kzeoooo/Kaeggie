import path from 'node:path';
import sharp from 'sharp';

const srcDir = path.resolve('resources/brand-src');
const outDir = path.resolve('public/images');

const targets = [
    { name: 'showcase', maxWidth: 1200, webpQuality: 80, jpgQuality: 82 },
    { name: 'imagelogin', maxWidth: 1200, webpQuality: 80, jpgQuality: 82 },
];

for (const item of targets) {
    const input = path.join(srcDir, `${item.name}.jpg`);
    const base = sharp(input).resize({ width: item.maxWidth, withoutEnlargement: true });

    const webpInfo = await base
        .clone()
        .webp({ quality: item.webpQuality })
        .toFile(path.join(outDir, `${item.name}.webp`));

    const jpgInfo = await base
        .clone()
        .jpeg({ quality: item.jpgQuality, mozjpeg: true })
        .toFile(path.join(outDir, `${item.name}.jpg`));

    console.log(item.name, {
        webp: `${webpInfo.width}x${webpInfo.height} (${Math.round(webpInfo.size / 1024)} KB)`,
        jpg: `${jpgInfo.width}x${jpgInfo.height} (${Math.round(jpgInfo.size / 1024)} KB)`,
    });
}
