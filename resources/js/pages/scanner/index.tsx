import { Head, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { BrowserMultiFormatOneDReader } from '@zxing/browser';
import { Camera, CameraOff, ScanBarcode } from 'lucide-react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function ScannerIndex() {
    const videoRef = useRef<HTMLVideoElement | null>(null);
    const controlsRef = useRef<{ stop: () => void } | null>(null);
    const scanningRef = useRef(false);
    useEffect(() => {
        return () => {
            scanningRef.current = false;
            controlsRef.current?.stop();
        };
    }, []);
    const [starting, setStarting] = useState(false);
    const [error, setError] = useState('');
    const [barcode, setBarcode] = useState('');

    const stopScanner = () => {
        scanningRef.current = false;
        controlsRef.current?.stop();
        controlsRef.current = null;
    };

    const findProduct = (value: string) => {
        const code = value.trim();

        if (!code) {
            setError('Saisis ou scanne un code-barres.');
            return;
        }

        stopScanner();
        router.get(`/scanner/lookup/${encodeURIComponent(code)}`);
    };

    const startScanner = async () => {
        if (!videoRef.current || starting) return;

        setError('');
        setStarting(true);
        scanningRef.current = true;

        try {
            const reader = new BrowserMultiFormatOneDReader(undefined, {
                delayBetweenScanAttempts: 100,
                delayBetweenScanSuccess: 500,
            });

            const controls = await reader.decodeFromConstraints(
                {
                    video: {
                        facingMode: { ideal: 'environment' },
                        width: { ideal: 1920 },
                        height: { ideal: 1080 },
                    },
                },
                videoRef.current,
                (result) => {
                    if (!result || !scanningRef.current) return;

                    scanningRef.current = false;
                    controlsRef.current?.stop();

                    const code = result.getText();
                    setBarcode(code);
                    router.get(`/scanner/lookup/${encodeURIComponent(code)}`);
                },
            );

            controlsRef.current = controls;
        } catch {
            scanningRef.current = false;
            setError(
                "Impossible d'accéder à la caméra. Vérifie les autorisations de ton navigateur ou utilise la saisie manuelle.",
            );
        } finally {
            setStarting(false);
        }
    };

    return (
        <>
            <Head title="Scanner un produit" />

            <div className="space-y-6">
                <Heading
                    title="Scanner un produit"
                    description="Scanne le code-barres pour accéder directement aux mouvements de stock."
                />

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Camera className="size-5" />
                            Caméra
                        </CardTitle>
                    </CardHeader>

                    <CardContent className="space-y-4">
                        <div className="overflow-hidden rounded-lg bg-black">
                            <video
                                ref={videoRef}
                                className="aspect-video w-full object-cover"
                                muted
                                playsInline
                            />
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                onClick={startScanner}
                                disabled={starting}
                            >
                                <Camera />
                                {starting ? 'Démarrage...' : 'Démarrer le scan'}
                            </Button>

                            <Button
                                type="button"
                                variant="outline"
                                onClick={stopScanner}
                            >
                                <CameraOff />
                                Arrêter
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <ScanBarcode className="size-5" />
                            Saisie manuelle
                        </CardTitle>
                    </CardHeader>

                    <CardContent className="space-y-3">
                        <div className="grid gap-2">
                            <Label htmlFor="barcode">Code-barres</Label>
                            <Input
                                id="barcode"
                                value={barcode}
                                onChange={(event) =>
                                    setBarcode(event.target.value)
                                }
                                placeholder="Ex. : HIR-..."
                                onKeyDown={(event) => {
                                    if (event.key === 'Enter') {
                                        findProduct(barcode);
                                    }
                                }}
                            />
                        </div>

                        <Button
                            type="button"
                            onClick={() => findProduct(barcode)}
                        >
                            Rechercher le produit
                        </Button>

                        {error && (
                            <p className="text-sm text-destructive">{error}</p>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
