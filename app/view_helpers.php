<?php

function h(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(int $page, string $view = '', int $id = 0): string
{
    $query = ['page' => $page];
    if ($view !== '') {
        $query['view'] = $view;
    }
    if ($id > 0) {
        $query['id'] = $id;
    }
    return (defined('INVENTORY_PREVIEW') ? '?' : '/?') . http_build_query($query);
}
