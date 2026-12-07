<?php
declare(strict_types=1);

/**
 * AgroSena - Generador de códigos QR en PHP puro (sin Composer ni internet).
 *
 * Implementa la norma ISO/IEC 18004 en modo BYTE, versiones 1 a 40.
 * El algoritmo sigue la estructura de la implementación de referencia de
 * Project Nayuki (licencia MIT): https://www.nayuki.io/page/qr-code-generator-library
 *
 * Uso:  echo qrSvg('https://ejemplo.test/verificar?c=123', 'Código QR de verificación');
 *
 * Pasos que hace el generador (para estudiarlo en clase):
 *  1. Convierte el texto a bytes UTF-8 y elige la versión (tamaño) más pequeña.
 *  2. Agrega el modo, la longitud, los datos y el relleno (0xEC / 0x11).
 *  3. Calcula la corrección de errores Reed-Solomon y entrelaza los bloques.
 *  4. Dibuja los patrones fijos (buscadores, alineación, tiempos, formato).
 *  5. Ubica los datos en zigzag y elige la máscara con menor penalización.
 */

const QR_ECC_POR_BLOQUE = [
    'L' => [-1, 7, 10, 15, 20, 26, 18, 20, 24, 30, 18, 20, 24, 26, 30, 22, 24, 28, 30, 28, 28, 28, 28, 30, 30, 26, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
    'M' => [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28],
    'Q' => [-1, 13, 22, 18, 26, 18, 24, 18, 22, 20, 24, 28, 26, 24, 20, 30, 24, 28, 28, 26, 30, 28, 30, 30, 30, 30, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
    'H' => [-1, 17, 28, 22, 16, 22, 28, 26, 26, 24, 28, 24, 28, 22, 24, 24, 30, 28, 28, 26, 28, 30, 24, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
];

const QR_NUM_BLOQUES = [
    'L' => [-1, 1, 1, 1, 1, 1, 2, 2, 2, 2, 4, 4, 4, 4, 4, 6, 6, 6, 6, 7, 8, 8, 9, 9, 10, 12, 12, 12, 13, 14, 15, 16, 17, 18, 19, 19, 20, 21, 22, 24, 25],
    'M' => [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49],
    'Q' => [-1, 1, 1, 2, 2, 4, 4, 6, 6, 8, 8, 8, 10, 12, 16, 12, 17, 16, 18, 21, 20, 23, 23, 25, 27, 29, 34, 34, 35, 38, 40, 43, 45, 48, 51, 53, 56, 59, 62, 65, 68],
    'H' => [-1, 1, 1, 2, 4, 4, 4, 5, 6, 8, 8, 11, 11, 16, 16, 18, 16, 19, 21, 25, 25, 25, 34, 30, 32, 35, 37, 40, 42, 45, 48, 51, 54, 57, 60, 63, 66, 70, 74, 77, 81],
];

const QR_BITS_FORMATO_NIVEL = ['L' => 1, 'M' => 0, 'Q' => 3, 'H' => 2];

final class CodigoQr
{
    /** @var array<int, array<int, bool>> */
    private array $modulos = [];
    /** @var array<int, array<int, bool>> */
    private array $esFuncion = [];
    public readonly int $tamano;

    private function __construct(public readonly int $version, private readonly string $nivel, array $palabras)
    {
        $this->tamano = $version * 4 + 17;
        for ($y = 0; $y < $this->tamano; $y++) {
            $this->modulos[$y] = array_fill(0, $this->tamano, false);
            $this->esFuncion[$y] = array_fill(0, $this->tamano, false);
        }
        $this->dibujarPatronesFijos();
        $this->dibujarPalabras($this->agregarEccEntrelazar($palabras));

        $mejorMascara = 0;
        $menorPenalizacion = PHP_INT_MAX;
        for ($m = 0; $m < 8; $m++) {
            $this->aplicarMascara($m);
            $this->dibujarBitsFormato($m);
            $p = $this->penalizacion();
            if ($p < $menorPenalizacion) {
                $menorPenalizacion = $p;
                $mejorMascara = $m;
            }
            $this->aplicarMascara($m); // XOR otra vez = deshacer
        }
        $this->aplicarMascara($mejorMascara);
        $this->dibujarBitsFormato($mejorMascara);
    }

    /** Codifica un texto (UTF-8) en modo byte con el nivel de corrección indicado. */
    public static function desdeTexto(string $texto, string $nivel = 'M'): self
    {
        if (!isset(QR_BITS_FORMATO_NIVEL[$nivel])) {
            throw new InvalidArgumentException('Nivel de corrección no válido.');
        }
        $bytes = array_values(unpack('C*', $texto) ?: []);
        $n = count($bytes);
        for ($version = 1; $version <= 40; $version++) {
            $bitsConteo = $version <= 9 ? 8 : 16;
            $capacidad = self::palabrasDeDatos($version, $nivel) * 8;
            if ($n < (1 << $bitsConteo) && 4 + $bitsConteo + $n * 8 <= $capacidad) {
                break;
            }
        }
        if ($version > 40) {
            throw new LengthException('El texto es demasiado largo para un código QR.');
        }
        $bits = [];
        self::agregarBits($bits, 0b0100, 4);              // modo byte
        self::agregarBits($bits, $n, $bitsConteo);         // longitud
        foreach ($bytes as $b) {
            self::agregarBits($bits, $b, 8);               // datos
        }
        $capacidad = self::palabrasDeDatos($version, $nivel) * 8;
        self::agregarBits($bits, 0, min(4, $capacidad - count($bits)));   // terminador
        self::agregarBits($bits, 0, (8 - count($bits) % 8) % 8);          // completar byte
        for ($relleno = 0xEC; count($bits) < $capacidad; $relleno ^= 0xEC ^ 0x11) {
            self::agregarBits($bits, $relleno, 8);
        }
        $palabras = array_fill(0, intdiv(count($bits), 8), 0);
        foreach ($bits as $i => $bit) {
            $palabras[$i >> 3] |= $bit << (7 - ($i & 7));
        }
        return new self($version, $nivel, $palabras);
    }

    public function oscuro(int $x, int $y): bool
    {
        return $x >= 0 && $x < $this->tamano && $y >= 0 && $y < $this->tamano && $this->modulos[$y][$x];
    }

    // ---------- Capacidad ----------

    private static function modulosDatosBrutos(int $ver): int
    {
        $r = (16 * $ver + 128) * $ver + 64;
        if ($ver >= 2) {
            $numAlin = intdiv($ver, 7) + 2;
            $r -= (25 * $numAlin - 10) * $numAlin - 55;
            if ($ver >= 7) {
                $r -= 36;
            }
        }
        return $r;
    }

    private static function palabrasDeDatos(int $ver, string $nivel): int
    {
        return intdiv(self::modulosDatosBrutos($ver), 8)
            - QR_ECC_POR_BLOQUE[$nivel][$ver] * QR_NUM_BLOQUES[$nivel][$ver];
    }

    private static function agregarBits(array &$bits, int $valor, int $cantidad): void
    {
        for ($i = $cantidad - 1; $i >= 0; $i--) {
            $bits[] = ($valor >> $i) & 1;
        }
    }

    // ---------- Reed-Solomon (GF(256), polinomio 0x11D) ----------

    private static function multiplicar(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z;
    }

    private static function divisorRs(int $grado): array
    {
        $r = array_fill(0, $grado, 0);
        $r[$grado - 1] = 1;
        $raiz = 1;
        for ($i = 0; $i < $grado; $i++) {
            for ($j = 0; $j < $grado; $j++) {
                $r[$j] = self::multiplicar($r[$j], $raiz);
                if ($j + 1 < $grado) {
                    $r[$j] ^= $r[$j + 1];
                }
            }
            $raiz = self::multiplicar($raiz, 0x02);
        }
        return $r;
    }

    private static function residuoRs(array $datos, array $divisor): array
    {
        $r = array_fill(0, count($divisor), 0);
        foreach ($datos as $b) {
            $factor = $b ^ array_shift($r);
            $r[] = 0;
            foreach ($divisor as $i => $coef) {
                $r[$i] ^= self::multiplicar($coef, $factor);
            }
        }
        return $r;
    }

    private function agregarEccEntrelazar(array $datos): array
    {
        $numBloques = QR_NUM_BLOQUES[$this->nivel][$this->version];
        $eccBloque = QR_ECC_POR_BLOQUE[$this->nivel][$this->version];
        $brutas = intdiv(self::modulosDatosBrutos($this->version), 8);
        $numCortos = $numBloques - $brutas % $numBloques;
        $largoCorto = intdiv($brutas, $numBloques);
        $divisor = self::divisorRs($eccBloque);

        $bloques = [];
        $k = 0;
        for ($i = 0; $i < $numBloques; $i++) {
            $largo = $largoCorto - $eccBloque + ($i < $numCortos ? 0 : 1);
            $dat = array_slice($datos, $k, $largo);
            $k += $largo;
            $ecc = self::residuoRs($dat, $divisor);
            if ($i < $numCortos) {
                $dat[] = 0; // marcador que luego se omite
            }
            $bloques[] = array_merge($dat, $ecc);
        }
        $resultado = [];
        $largoBloque = count($bloques[0]);
        for ($i = 0; $i < $largoBloque; $i++) {
            foreach ($bloques as $j => $bloque) {
                if ($i !== $largoCorto - $eccBloque || $j >= $numCortos) {
                    $resultado[] = $bloque[$i];
                }
            }
        }
        return $resultado;
    }

    // ---------- Patrones fijos ----------

    private function fijar(int $x, int $y, bool $oscuro): void
    {
        $this->modulos[$y][$x] = $oscuro;
        $this->esFuncion[$y][$x] = true;
    }

    private function dibujarPatronesFijos(): void
    {
        $t = $this->tamano;
        for ($i = 0; $i < $t; $i++) {           // patrones de tiempo
            $this->fijar(6, $i, $i % 2 === 0);
            $this->fijar($i, 6, $i % 2 === 0);
        }
        $this->dibujarBuscador(3, 3);          // tres patrones buscadores
        $this->dibujarBuscador($t - 4, 3);
        $this->dibujarBuscador(3, $t - 4);

        $pos = $this->posicionesAlineacion();  // patrones de alineación
        $n = count($pos);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->fijar($pos[$i] + $dx, $pos[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->dibujarBitsFormato(0);          // reserva el área de formato
        $this->dibujarVersion();
    }

    private function dibujarBuscador(int $x, int $y): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $d = max(abs($dx), abs($dy));
                $xx = $x + $dx;
                $yy = $y + $dy;
                if ($xx >= 0 && $xx < $this->tamano && $yy >= 0 && $yy < $this->tamano) {
                    $this->fijar($xx, $yy, $d !== 2 && $d !== 4);
                }
            }
        }
    }

    private function posicionesAlineacion(): array
    {
        if ($this->version === 1) {
            return [];
        }
        $num = intdiv($this->version, 7) + 2;
        $paso = $this->version === 32 ? 26
            : (int)ceil(($this->version * 4 + 4) / ($num * 2 - 2)) * 2;
        $r = [6];
        for ($p = $this->tamano - 7; count($r) < $num; $p -= $paso) {
            array_splice($r, 1, 0, [$p]);
        }
        return $r;
    }

    private function dibujarBitsFormato(int $mascara): void
    {
        $datos = (QR_BITS_FORMATO_NIVEL[$this->nivel] << 3) | $mascara;
        $rem = $datos;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($datos << 10) | $rem) ^ 0x5412;
        $bit = static fn (int $i): bool => (($bits >> $i) & 1) !== 0;
        $t = $this->tamano;

        for ($i = 0; $i <= 5; $i++) {
            $this->fijar(8, $i, $bit($i));
        }
        $this->fijar(8, 7, $bit(6));
        $this->fijar(8, 8, $bit(7));
        $this->fijar(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->fijar(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->fijar($t - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->fijar(8, $t - 15 + $i, $bit($i));
        }
        $this->fijar(8, $t - 8, true); // módulo oscuro obligatorio
    }

    private function dibujarVersion(): void
    {
        if ($this->version < 7) {
            return;
        }
        $rem = $this->version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $bits = ($this->version << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
            $oscuro = (($bits >> $i) & 1) !== 0;
            $a = $this->tamano - 11 + $i % 3;
            $b = intdiv($i, 3);
            $this->fijar($a, $b, $oscuro);
            $this->fijar($b, $a, $oscuro);
        }
    }

    // ---------- Datos y máscara ----------

    private function dibujarPalabras(array $datos): void
    {
        $i = 0;
        $totalBits = count($datos) * 8;
        for ($derecha = $this->tamano - 1; $derecha >= 1; $derecha -= 2) {
            if ($derecha === 6) {
                $derecha = 5;
            }
            for ($vert = 0; $vert < $this->tamano; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $derecha - $j;
                    $haciaArriba = (($derecha + 1) & 2) === 0;
                    $y = $haciaArriba ? $this->tamano - 1 - $vert : $vert;
                    if (!$this->esFuncion[$y][$x] && $i < $totalBits) {
                        $this->modulos[$y][$x] = (($datos[$i >> 3] >> (7 - ($i & 7))) & 1) !== 0;
                        $i++;
                    }
                }
            }
        }
    }

    private function aplicarMascara(int $m): void
    {
        for ($y = 0; $y < $this->tamano; $y++) {
            for ($x = 0; $x < $this->tamano; $x++) {
                if ($this->esFuncion[$y][$x]) {
                    continue;
                }
                $invertir = match ($m) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => $x * $y % 2 + $x * $y % 3 === 0,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
                    7 => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                };
                if ($invertir) {
                    $this->modulos[$y][$x] = !$this->modulos[$y][$x];
                }
            }
        }
    }

    /** Penalización de la norma: filas/columnas iguales, bloques 2x2, falsos buscadores y balance. */
    private function penalizacion(): int
    {
        $t = $this->tamano;
        $p = 0;
        $lineas = [];
        for ($y = 0; $y < $t; $y++) {
            $lineas[] = $this->modulos[$y];
        }
        for ($x = 0; $x < $t; $x++) {
            $lineas[] = array_column($this->modulos, $x);
        }
        foreach ($lineas as $linea) {
            $corrida = 1;
            for ($i = 1; $i <= $t; $i++) {
                if ($i < $t && $linea[$i] === $linea[$i - 1]) {
                    $corrida++;
                    continue;
                }
                if ($corrida >= 5) {
                    $p += 3 + ($corrida - 5);
                }
                $corrida = 1;
            }
            $texto = implode('', array_map(static fn (bool $v): string => $v ? '1' : '0', $linea));
            $relleno = str_repeat('0', 4) . $texto . str_repeat('0', 4);
            $p += 40 * (substr_count($relleno, '00001011101') + substr_count($relleno, '10111010000'));
        }
        for ($y = 0; $y < $t - 1; $y++) {
            for ($x = 0; $x < $t - 1; $x++) {
                $c = $this->modulos[$y][$x];
                if ($c === $this->modulos[$y][$x + 1] && $c === $this->modulos[$y + 1][$x] && $c === $this->modulos[$y + 1][$x + 1]) {
                    $p += 3;
                }
            }
        }
        $oscuros = 0;
        foreach ($this->modulos as $fila) {
            $oscuros += count(array_filter($fila));
        }
        $total = $t * $t;
        $k = (int)ceil(abs($oscuros * 20 - $total * 10) / $total) - 1;
        return $p + max(0, $k) * 10;
    }
}

/**
 * Devuelve el código QR como SVG listo para insertar en HTML (escala libre, ideal para imprimir).
 * El texto alternativo se escapa; el contenido del QR nunca se interpreta como HTML.
 */
function qrSvg(string $texto, string $descripcion = 'Código QR', int $margen = 4): string
{
    $qr = CodigoQr::desdeTexto($texto, 'M');
    $lado = $qr->tamano + 2 * $margen;
    $trazo = '';
    for ($y = 0; $y < $qr->tamano; $y++) {
        for ($x = 0; $x < $qr->tamano; $x++) {
            if ($qr->oscuro($x, $y)) {
                $trazo .= 'M' . ($x + $margen) . ',' . ($y + $margen) . 'h1v1h-1z';
            }
        }
    }
    $desc = htmlspecialchars($descripcion, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $lado . ' ' . $lado . '"'
        . ' shape-rendering="crispEdges" role="img" aria-label="' . $desc . '">'
        . '<title>' . $desc . '</title>'
        . '<rect width="100%" height="100%" fill="#ffffff"/>'
        . '<path fill="#000000" d="' . $trazo . '"/></svg>';
}