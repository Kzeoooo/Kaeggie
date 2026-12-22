import fs from 'node:fs/promises';
import path from 'node:path';
import sharp from 'sharp';
import pngToIco from 'png-to-ico';

const brandDir = path.resolve('public/images/brand');
const stackedSrc = path.join(brandDir, 'logo-stacked.png');
const horizontalSrc = path.join(brandDir, 'logo-horizontal.png');

/**
 * Convert a transparent dark PNG buffer to pure white (#FFFFFF) preserving alpha.
 */
async function toWhiteLogo(inputBuffer) {
    const { data, info } = await sharp(inputBuffer)
        .ensureAlpha()
        .raw()
        .toBuffer({ resolveWithObject: true });

    const out = Buffer.from(data);
    for (let i = 0; i < out.length; i += 4) {
        if (out[i + 3] > 0) {
            out[i] = 255;
            out[i + 1] = 255;
            out[i + 2] = 255;
        }
    }

    return sharp(out, {
        raw: {
            width: info.width,
            height: info.height,
            channels: 4,
        },
    })
        .png()
        .toBuffer();
}

async function generateLogos() {
    const horizontalTrimmed = await sharp(horizontalSrc).trim().png().toBuffer();
    const horizontalWhite = await toWhiteLogo(horizontalTrimmed);

    await sharp(horizontalTrimmed)
        .resize({ width: 320 })
        .png()
        .toFile(path.join(brandDir, 'logo-horizontal-dark.png'));
    await sharp(horizontalTrimmed)
        .resize({ width: 640 })
        .png()
        .toFile(path.join(brandDir, 'logo-horizontal-dark@2x.png'));

    await sharp(horizontalWhite)
        .resize({ width: 320 })
        .png()
        .toFile(path.join(brandDir, 'logo-horizontal-light.png'));
    await sharp(horizontalWhite)
        .resize({ width: 640 })
        .png()
        .toFile(path.join(brandDir, 'logo-horizontal-light@2x.png'));

    const stackedTrimmed = await sharp(stackedSrc).trim().png().toBuffer();
    const stackedWhite = await toWhiteLogo(stackedTrimmed);

    await sharp(stackedTrimmed)
        .resize({ height: 320 })
        .png()
        .toFile(path.join(brandDir, 'logo-stacked-dark.png'));
    await sharp(stackedTrimmed)
        .resize({ height: 640 })
        .png()
        .toFile(path.join(brandDir, 'logo-stacked-dark@2x.png'));

    await sharp(stackedWhite)
        .resize({ height: 320 })
        .png()
        .toFile(path.join(brandDir, 'logo-stacked-light.png'));
    await sharp(stackedWhite)
        .resize({ height: 640 })
        .png()
        .toFile(path.join(brandDir, 'logo-stacked-light@2x.png'));

    return stackedTrimmed;
}

async function generateIconsAndOg(stackedTrimmed) {
    // Deteksi batas bawah ornamen daun pada stackedTrimmed secara presisi
    const { data, info } = await sharp(stackedTrimmed)
        .ensureAlpha()
        .raw()
        .toBuffer({ resolveWithObject: true });

    let leafEndY = Math.round(info.height * 0.42);
    let sawLeaf = false;
    for (let y = 0; y < Math.round(info.height * 0.55); y++) {
        let rowHasInk = false;
        // Periksa area tengah (30%..75% lebar) tempat daun berada agar tidak terkena puncak huruf 'k' di kiri
        const startX = Math.round(info.width * 0.30);
        const endX = Math.round(info.width * 0.75);
        for (let x = startX; x < endX; x++) {
            const idx = (y * info.width + x) * 4;
            if (data[idx + 3] > 20) {
                rowHasInk = true;
                break;
            }
        }
        if (rowHasInk) {
            sawLeaf = true;
        } else if (sawLeaf) {
            leafEndY = y;
            break;
        }
    }

    const leafBuffer = await sharp(stackedTrimmed)
        .extract({
            left: Math.round(info.width * 0.30),
            top: 0,
            width: Math.round(info.width * 0.45),
            height: leafEndY,
        })
        .trim()
        .png()
        .toBuffer();

    const makeSquareIcon = async (size, background = { r: 0, g: 0, b: 0, alpha: 0 }, paddingRatio = 0.14) => {
        const inner = Math.round(size * (1 - paddingRatio * 2));
        const resized = await sharp(leafBuffer)
            .resize(inner, inner, { fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 } })
            .png()
            .toBuffer();

        return sharp({
            create: {
                width: size,
                height: size,
                channels: 4,
                background,
            },
        })
            .composite([{ input: resized, gravity: 'center' }])
            .png()
            .toBuffer();
    };

    const fav16 = await makeSquareIcon(16, { r: 0, g: 0, b: 0, alpha: 0 }, 0.08);
    const fav32 = await makeSquareIcon(32, { r: 0, g: 0, b: 0, alpha: 0 }, 0.08);
    const fav48 = await makeSquareIcon(48, { r: 0, g: 0, b: 0, alpha: 0 }, 0.08);

    await fs.writeFile(path.join(brandDir, 'favicon-32.png'), fav32);

    const icoBuffer = await pngToIco([fav16, fav32, fav48]);
    await fs.writeFile(path.resolve('public/favicon.ico'), icoBuffer);

    const appleTouch = await makeSquareIcon(180, { r: 255, g: 255, b: 255, alpha: 1 }, 0.16);
    await fs.writeFile(path.join(brandDir, 'apple-touch-icon.png'), appleTouch);

    const icon192 = await makeSquareIcon(192, { r: 255, g: 248, b: 251, alpha: 1 }, 0.16);
    await fs.writeFile(path.join(brandDir, 'icon-192.png'), icon192);

    const icon512 = await makeSquareIcon(512, { r: 255, g: 248, b: 251, alpha: 1 }, 0.16);
    await fs.writeFile(path.join(brandDir, 'icon-512.png'), icon512);

    // OG Image 1200x630 pada latar brand.surface (#fff8fb)
    const ogLogo = await sharp(stackedTrimmed)
        .resize({ height: 420 })
        .png()
        .toBuffer();

    await sharp({
        create: {
            width: 1200,
            height: 630,
            channels: 4,
            background: { r: 255, g: 248, b: 251, alpha: 1 },
        },
    })
        .composite([{ input: ogLogo, gravity: 'center' }])
        .png()
        .toFile(path.join(brandDir, 'og-image.png'));
}

const stackedTrimmed = await generateLogos();
await generateIconsAndOg(stackedTrimmed);

console.log('Brand assets generated successfully in public/images/brand/ and public/favicon.ico');
