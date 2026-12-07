<?php
declare(strict_types=1);
// AgroSena - Crea la clave secreta que firma los códigos QR de las facturas.
// Solo se ejecuta desde CMD:   php scripts\crear_clave_qr.php
// Se ejecuta UNA sola vez por instalación. Si la clave cambia, todos los QR
// que ya estén impresos dejan de verificarse.
if (PHP_SAPI !== 'cli') { exit(1); }

$archivo = dirname(__DIR__) . '/app/clave_qr.local.php';

if (is_file($archivo)) {
    fwrite(STDERR, "La clave ya existe en app/clave_qr.local.php. No se cambió nada.\n");
    fwrite(STDERR, "Si la reemplaza, las facturas ya impresas dejarán de verificarse.\n");
    exit(1);
}

$clave = bin2hex(random_bytes(32)); // 256 bits aleatorios
$contenido = "<?php\n"
    . "// Clave secreta de AgroSena para firmar los códigos QR.\n"
    . "// NO la comparta, NO la suba a GitHub ni a Drive. Está protegida por .gitignore.\n"
    . "return ['clave' => '" . $clave . "'];\n";

if (file_put_contents($archivo, $contenido, LOCK_EX) === false) {
    fwrite(STDERR, "No se pudo crear el archivo. Revise los permisos de la carpeta app.\n");
    exit(1);
}
echo "Clave del código QR creada en app/clave_qr.local.php\n";
echo "Ya puede abrir el detalle de una factura y ver su código QR.\n";
