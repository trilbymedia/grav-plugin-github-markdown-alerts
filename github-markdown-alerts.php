<?php
namespace Grav\Plugin;

use Composer\Autoload\ClassLoader;
use Grav\Common\Markdown\Extension\MarkdownExtensionRegistry;
use Grav\Common\Plugin;
use Grav\Plugin\GithubMarkdownAlerts\AlertsExtension;
use RocketTheme\Toolbox\Event\Event;

/**
 * Class GithubMarkdownAlertsPlugin
 * @package Grav\Plugin
 */
class GithubMarkdownAlertsPlugin extends Plugin
{
    /**
     * @return array
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onMarkdownInitialized' => ['onMarkdownInitialized', 0],
            'onTwigSiteVariables'   => ['onTwigSiteVariables', 0],
            'registerEditorProPlugin' => ['registerEditorProPlugin', 0]
        ];
    }

    /**
     * Composer autoload
     *
     * @return ClassLoader
     */
    public function autoload(): ClassLoader
    {
        return require __DIR__ . '/vendor/autoload.php';
    }

    public function onMarkdownInitialized(Event $event)
    {
        $registry = new MarkdownExtensionRegistry($event['markdown'], $event['page'] ?? null);
        $registry->add(new AlertsExtension($this->config->get('plugins.github-markdown-alerts')));
    }

    public function onTwigSiteVariables()
    {
        if ($this->config->get('plugins.github-markdown-alerts.include_css')) {
            $this->grav['assets']
                ->add('plugin://github-markdown-alerts/assets/github-markdown-alerts.css');
            $colors = (array) $this->config->get('plugins.github-markdown-alerts.colors', []);
            $vars = '';
            foreach (['note', 'tip', 'important', 'warning', 'caution'] as $type) {
                foreach (['border', 'title'] as $part) {
                    $color = static::cssColor($colors["{$type}-{$part}"] ?? null);
                    if ($color !== null) {
                        $vars .= "    --gh-alert-{$type}-{$part}-color: {$color};\n";
                    }
                }
            }
            $theme = ":root {\n{$vars}}";
            $this->grav['assets']->addInlineCss($theme);
        }
    }

    /**
     * A color value that is safe to print inside the inline style block: a hex
     * color, a color keyword, or an rgb()/hsl() function. Anything else is
     * dropped, so a value can't end the declaration or the style element.
     */
    public static function cssColor(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        $pattern = '/^(#[0-9a-f]{3,8}|[a-z]+|(rgb|rgba|hsl|hsla)\([0-9a-z.,%\s\/+-]*\))$/i';

        return preg_match($pattern, $value) ? $value : null;
    }

    public function registerEditorProPlugin($event)
    {
        $plugins = $event['plugins'];
        
        // Add Editor Pro GitHub alerts integration JavaScript
        $plugins['js'][] = 'plugin://github-markdown-alerts/editor-pro/github-alerts-integration.js';
        
        $event['plugins'] = $plugins;
        return $event;
    }
}
