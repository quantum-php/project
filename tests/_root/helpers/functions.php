<?php

use Quantum\Storage\Factories\FileSystemFactory;
use Quantum\HttpClient\HttpClient;

function url_with_lang(string $lang): string
{
    if (!in_array($lang, (array) config()->get('lang.supported'))) {
        $lang = config()->get('lang.default_locale');
    }

    $uri = (string) route_uri();

    $langPosition = array_search('@lang', explode('/', str_replace('?', '', trim((string) current_route(), '/'))), true);

    if ($langPosition === false) {
        return base_url() . $uri;
    }

    $path = strtok($uri, '?');
    $query = substr($uri, strlen($path));

    $segments = array_filter(explode('/', $path), fn (string $segment): bool => $segment !== '');

    array_splice($segments, $langPosition, route_token('lang') === null ? 0 : 1, [$lang]);

    return base_url() . '/' . implode('/', $segments) . $query;
}

function save_remote_image(string $imageUrl, string $userDirectory, string $imageName): string
{
    $fs = FileSystemFactory::get();

    $imageName = slugify($imageName) . '.jpg';

    $httpClient = new HttpClient();
    $httpClient->createRequest($imageUrl);
    $httpClient->setMethod('GET');
    $httpClient->setOpt(CURLOPT_FOLLOWLOCATION, true);
    $httpClient->start();

    $fs->put(uploads_dir() . DS . $userDirectory . DS . $imageName, $httpClient->getResponseBody());

    return $imageName;
}

function textCleanUp(string $text)
{
    return str_replace(['"', '\'', '-'], '', $text);
}

function image_file_name(string $name): string
{
    return slugify($name) . '.jpg';
}
