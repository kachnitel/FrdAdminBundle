<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

/**
 * Optional capability for data sources that supply their own admin page templates.
 *
 * Keys are page actions (`index`, `show`); values are Twig template names. Missing keys
 * fall back to the admin bundle's convention path, then to its default template.
 *
 * Templates should extend the bundle default (`@KachnitelAdmin/admin/datasource_index.html.twig`
 * or `datasource_show.html.twig`) and override only the `content` block.
 */
interface TemplateAwareDataSourceInterface
{
    /**
     * @return array<string, string> action => Twig template name
     */
    public function getTemplates(): array;
}
