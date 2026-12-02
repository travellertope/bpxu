'use client';

import { useEffect, useState } from 'react';
import QRCodeLib from 'qrcode';

interface Props {
    value: string;
    size?: number;
    fgColor?: string;
    bgColor?: string;
    className?: string;
}

export default function QRCode({ value, size = 128, fgColor = '#111317', bgColor = '#ffffff', className }: Props) {
    const [dataUrl, setDataUrl] = useState<string>('');

    useEffect(() => {
        QRCodeLib.toDataURL(value, {
            width: size,
            margin: 1,
            color: { dark: fgColor, light: bgColor },
            errorCorrectionLevel: 'M',
        }).then(setDataUrl).catch(() => {});
    }, [value, size, fgColor, bgColor]);

    if (!dataUrl) return <div style={{ width: size, height: size, background: bgColor }} />;

    // eslint-disable-next-line @next/next/no-img-element
    return <img src={dataUrl} alt="QR code" width={size} height={size} className={className} />;
}
