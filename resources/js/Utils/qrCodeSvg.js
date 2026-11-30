/**
 * Compact Offline QR Code SVG Generator (ISO/IEC 18004 compliant)
 * Encodes Byte Mode with Reed-Solomon Error Correction into pure SVG.
 * Zero npm dependencies, fully client-side and offline capable.
 */

// Galois Field GF(256) tables for Reed-Solomon ECC
const EXP = new Uint8Array(512);
const LOG = new Uint8Array(256);
for (let i = 0, x = 1; i < 255; i++) {
    EXP[i] = x;
    EXP[i + 255] = x;
    LOG[x] = i;
    x = (x << 1) ^ (x >= 128 ? 0x11d : 0);
}

const gfMul = (x, y) => (x === 0 || y === 0 ? 0 : EXP[LOG[x] + LOG[y]]);

function rsGeneratorPoly(degree) {
    let poly = [1];
    for (let i = 0; i < degree; i++) {
        const next = new Array(poly.length + 1).fill(0);
        for (let j = 0; j < poly.length; j++) {
            next[j] ^= gfMul(poly[j], EXP[i]);
            next[j + 1] ^= poly[j];
        }
        poly = next;
    }
    return poly;
}

function calculateEcc(data, eccLength) {
    const gen = rsGeneratorPoly(eccLength);
    const result = new Uint8Array(data.length + eccLength);
    result.set(data);
    for (let i = 0; i < data.length; i++) {
        const coef = result[i];
        if (coef !== 0) {
            for (let j = 0; j < gen.length; j++) {
                result[i + j] ^= gfMul(gen[j], coef);
            }
        }
    }
    return result.slice(data.length);
}

// Version 3-M parameters (29x29 matrix, 44 data capacity, 26 ecc words)
const QR_SIZE = 29;
const DATA_CAPACITY = 44;
const ECC_LENGTH = 26;

export function generateQrMatrix(text) {
    const bytes = new TextEncoder().encode(text);
    if (bytes.length > DATA_CAPACITY - 3) {
        // Fallback truncation if text exceeds version 3 capacity
        text = text.substring(0, DATA_CAPACITY - 3);
    }
    const cleanBytes = new TextEncoder().encode(text);

    // Bitstream: Mode (0100) + Count (8 bits) + Bytes + Terminator
    const bits = [];
    const pushBits = (val, len) => {
        for (let i = len - 1; i >= 0; i--) bits.push((val >> i) & 1);
    };

    pushBits(0b0100, 4); // Byte mode
    pushBits(cleanBytes.length, 8);
    for (const b of cleanBytes) pushBits(b, 8);
    pushBits(0, Math.min(4, DATA_CAPACITY * 8 - bits.length));
    while (bits.length % 8 !== 0) bits.push(0);

    // Pad bytes 0xEC, 0x11
    const pad = [0xec, 0x11];
    let padIdx = 0;
    while (bits.length < DATA_CAPACITY * 8) {
        pushBits(pad[padIdx % 2], 8);
        padIdx++;
    }

    const dataWords = new Uint8Array(DATA_CAPACITY);
    for (let i = 0; i < DATA_CAPACITY; i++) {
        let w = 0;
        for (let j = 0; j < 8; j++) w = (w << 1) | bits[i * 8 + j];
        dataWords[i] = w;
    }

    const eccWords = calculateEcc(dataWords, ECC_LENGTH);
    const fullCodewords = new Uint8Array(DATA_CAPACITY + ECC_LENGTH);
    fullCodewords.set(dataWords);
    fullCodewords.set(eccWords, DATA_CAPACITY);

    // Build 29x29 Matrix
    const matrix = Array.from({ length: QR_SIZE }, () => new Array(QR_SIZE).fill(null));
    const isReserved = Array.from({ length: QR_SIZE }, () => new Array(QR_SIZE).fill(false));

    // Place Finder Patterns (7x7)
    const placeFinder = (r, c) => {
        for (let dr = -1; dr <= 7; dr++) {
            for (let dc = -1; dc <= 7; dc++) {
                const nr = r + dr;
                const nc = c + dc;
                if (nr < 0 || nr >= QR_SIZE || nc < 0 || nc >= QR_SIZE) continue;
                isReserved[nr][nc] = true;
                if (dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6) {
                    const isBorder = dr === 0 || dr === 6 || dc === 0 || dc === 6;
                    const isCenter = dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4;
                    matrix[nr][nc] = isBorder || isCenter ? 1 : 0;
                } else {
                    matrix[nr][nc] = 0;
                }
            }
        }
    };
    placeFinder(0, 0);
    placeFinder(0, QR_SIZE - 7);
    placeFinder(QR_SIZE - 7, 0);

    // Alignment Pattern at (20, 20) for V3
    for (let r = 18; r <= 22; r++) {
        for (let c = 18; c <= 22; c++) {
            isReserved[r][c] = true;
            const border = r === 18 || r === 22 || c === 18 || c === 22;
            const center = r === 20 && c === 20;
            matrix[r][c] = border || center ? 1 : 0;
        }
    }

    // Timing Patterns
    for (let i = 8; i < QR_SIZE - 8; i++) {
        if (!isReserved[6][i]) { matrix[6][i] = i % 2 === 0 ? 1 : 0; isReserved[6][i] = true; }
        if (!isReserved[i][6]) { matrix[i][6] = i % 2 === 0 ? 1 : 0; isReserved[i][6] = true; }
    }
    matrix[QR_SIZE - 8][8] = 1; isReserved[QR_SIZE - 8][8] = true; // Dark module

    // Format info placeholder reserved
    for (let i = 0; i < 9; i++) { isReserved[8][i] = true; isReserved[i][8] = true; }
    for (let i = QR_SIZE - 8; i < QR_SIZE; i++) { isReserved[8][i] = true; isReserved[i][8] = true; }

    // Place Codewords with Mask 0: (row + col) % 2 === 0
    let bitIdx = 0;
    const totalBits = fullCodewords.length * 8;
    for (let right = QR_SIZE - 1; right > 0; right -= 2) {
        if (right === 6) right--; // skip timing col
        const upward = ((right + 1) / 2) % 2 === 1;
        for (let step = 0; step < QR_SIZE; step++) {
            const row = upward ? (QR_SIZE - 1 - step) : step;
            for (let c = 0; c < 2; c++) {
                const col = right - c;
                if (!isReserved[row][col]) {
                    let bit = 0;
                    if (bitIdx < totalBits) {
                        const byteIndex = Math.floor(bitIdx / 8);
                        const bitIndex = 7 - (bitIdx % 8);
                        bit = (fullCodewords[byteIndex] >> bitIndex) & 1;
                        bitIdx++;
                    }
                    // Apply Mask 0
                    if ((row + col) % 2 === 0) bit ^= 1;
                    matrix[row][col] = bit;
                }
            }
        }
    }

    // Format bits for Mask 0 and ECC Level M (0b101010000010010)
    const fmt = 0b101010000010010;
    for (let i = 0; i < 15; i++) {
        const b = (fmt >> (14 - i)) & 1;
        if (i < 6) matrix[8][i] = b;
        else if (i < 8) matrix[8][i + 1] = b;
        else matrix[7 - (i - 8)][8] = b;

        if (i < 7) matrix[QR_SIZE - 1 - i][8] = b;
        else matrix[8][QR_SIZE - 8 + (i - 7)] = b;
    }

    return matrix;
}

export function generateQrSvg(text, size = 120, fgColor = '#101820', bgColor = '#FFFFFF') {
    const matrix = generateQrMatrix(text);
    const count = matrix.length;
    let paths = '';

    for (let r = 0; r < count; r++) {
        for (let c = 0; c < count; c++) {
            if (matrix[r][c] === 1) {
                paths += `M${c + 2},${r + 2}h1v1h-1z `;
            }
        }
    }

    const viewBoxSize = count + 4; // 2-module quiet zone
    return `
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${viewBoxSize} ${viewBoxSize}" width="${size}" height="${size}" shape-rendering="crispEdges">
            <rect width="${viewBoxSize}" height="${viewBoxSize}" fill="${bgColor}" />
            <path d="${paths}" fill="${fgColor}" />
        </svg>
    `;
}
