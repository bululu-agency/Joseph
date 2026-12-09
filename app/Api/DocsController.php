<?php

declare(strict_types=1);

namespace Joseph\Api;

use Joseph\Controllers\Controller;
use Joseph\Core\Response;

/** Serves the OpenAPI document and a self-hosted Swagger UI. */
final class DocsController extends Controller
{
    public function spec(array $params): Response
    {
        $spec = (new OpenApi())->build(url('/api/v1'), $this->app->vite->version());
        return Response::json($spec);
    }

    public function ui(array $params): Response
    {
        $css = e(asset('/assets/swagger/swagger-ui.css'));
        $js = e(asset('/assets/swagger/swagger-ui-bundle.js'));
        $spec = e(url('/api/v1/openapi'));

        $html = <<<HTML
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Joseph API</title>
  <link rel="stylesheet" href="{$css}">
  <style>body{margin:0}.topbar{display:none}</style>
</head>
<body>
  <div id="swagger-ui"></div>
  <script src="{$js}"></script>
  <script>
    window.ui = SwaggerUIBundle({
      url: "{$spec}",
      dom_id: "#swagger-ui",
      deepLinking: true,
      persistAuthorization: true,
      tryItOutEnabled: true,
      docExpansion: "list",
      defaultModelsExpandDepth: 0
    });
  </script>
</body>
</html>
HTML;
        return Response::html($html);
    }
}
