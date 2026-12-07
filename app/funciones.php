<?php
declare(strict_types=1);

// Evita interpretar como HTML los textos que mostramos en la página.
function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
