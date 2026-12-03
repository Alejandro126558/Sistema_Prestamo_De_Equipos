<?php

/** Escapa valores dinámicos antes de insertarlos en el HTML. */
function e(string|int|null $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
