<?php
// Pega esto dentro de app/Jobs/FetchRegulatorySourceJob.php
// 1) Añade esta función dentro de la clase (por ejemplo al final):
private function isFoodTopic(string $title, ?string $summary, string $url, ?array $tags): bool
{
    $text = mb_strtolower($title . ' ' . ($summary ?? ''));
    $u    = mb_strtolower($url);

    $include = $tags['include_keywords'] ?? [];
    $exclude = $tags['exclude_keywords'] ?? [];
    $allow   = $tags['allow_path_prefixes'] ?? [];

    // 1) Excluir si aparece cualquier término de EXCLUDE
    foreach ($exclude as $term) {
        $term = mb_strtolower($term);
        if ($term !== '' && (str_contains($text, $term) || str_contains($u, $term))) {
            return false;
        }
    }

    // 2) Si hay allow_path_prefixes, exigir que el URL contenga al menos uno
    if (!empty($allow)) {
        $ok = false;
        foreach ($allow as $p) {
            $p = mb_strtolower($p);
            if ($p !== '' && str_contains($u, $p)) {
                $ok = true; break;
            }
        }
        if (!$ok) return false;
    }

    // 3) Si hay include_keywords, exigir que al menos una aparezca
    if (!empty($include)) {
        foreach ($include as $term) {
            $term = mb_strtolower($term);
            if ($term !== '' && (str_contains($text, $term) || str_contains($u, $term))) {
                return true;
            }
        }
        return false;
    }

    // Si no hay includes definidos, pasa
    return true;
}

// 2) DONDE procesas cada item/entrada ANTES DE INSERTAR, añade:
$tags = json_decode($source->tags ?? "{}", true);
if (!$this->isFoodTopic($title, $summary, $link, $tags)) {
    // Saltar este item: no es de alimentos/bebidas/suplementos
    return;
}
