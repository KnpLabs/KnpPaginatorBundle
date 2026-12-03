# KnpPaginatorBundle

This Composer package integrates Knp Components pagination with Symfony and
provides sliding pagination views and templates.

## Architecture

- Make changes to built-in target adapters and query execution in
  `knplabs/knp-components`. Make changes to Symfony service wiring, request
  integration, and sliding views in this bundle.
- When exposing a paginator default, verify the Symfony configuration key and
  its Knp Components option mapping in
  `src/DependencyInjection/KnpPaginatorExtension.php`. Cover the forwarded value
  in `tests/DependencyInjection/KnpPaginatorExtensionTest.php`.
- Put shared rendering-data changes in `src/Helper/Processor.php` so they reach
  both Twig and the optional Symfony PHP templating helper.
- Build Twig page and rel links with
  `knp_pagination_query(query, page, options)` so each paginator's page
  parameter and the first-page omission setting are respected.

## Where to look

- For supported PHP, Symfony, and Knp Components versions, use `composer.json`.
  The README's Knp Pager minimum is stale.
- For adding a custom pagination target through events, see
  `docs/custom_pagination_subscribers.md`.
- For template overrides and caller-supplied view or query parameters, see
  `docs/templates.md`.
