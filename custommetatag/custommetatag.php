<?php
/**
 * 2025 Custom Meta Tag Module
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 *
 * @author    David Zapata
 * @copyright 2025 David Zapata
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class CustomMetaTag extends Module
{
    public function __construct()
    {
        $this->name = 'custommetatag';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'David Zapata';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '1.7',
            'max' => _PS_VERSION_
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Custom Meta Tag Inserter');
        $this->description = $this->l('Adds custom meta tags to the <head> section of all pages.');
    }

    public function install()
    {
        return parent::install() &&
            $this->registerHook('displayHeader') &&
            Configuration::updateValue('CUSTOMMETATAG_CONTENT', '');
    }

    public function uninstall()
    {
        return Configuration::deleteByName('CUSTOMMETATAG_CONTENT') &&
            parent::uninstall();
    }

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitCustomMetaTag')) {
            $metaContent = Tools::getValue('CUSTOMMETATAG_CONTENT');

            // Validation Logic
            if ($this->validateMetaContent($metaContent)) {
                Configuration::updateValue('CUSTOMMETATAG_CONTENT', $metaContent, true); // true = html allowed
                $output .= $this->displayConfirmation($this->l('Settings updated'));
            } else {
                $output .= $this->displayError($this->l('Invalid content. Only <meta> tags are allowed. Forbidden: <script>, <style>, javascript:, on* events, etc.'));
            }
        }

        return $output . $this->renderForm();
    }

    /**
     * Validates that the content only contains safe <meta> tags
     */
    protected function validateMetaContent($content)
    {
        if (empty($content)) {
            return true;
        }

        $contentLower = strtolower($content);

        // 1. Blacklist for obvious dangerous tags/protocols
        $forbidden = [
            '<script',
            '</script>',
            '<style',
            '</style>',
            '<link',
            '<img',
            '<iframe',
            '<object',
            '<embed',
            'javascript:',
            'vbscript:',
            'data:',
        ];

        foreach ($forbidden as $badWord) {
            if (strpos($contentLower, $badWord) !== false) {
                return false;
            }
        }

        // 2. Event Handler Detection (e.g. onclick=, onmouseover=)
        // Matches space + on + characters + = (ignoring case)
        if (preg_match('/\son[a-z]+\s*=/i', $content)) {
            return false;
        }

        // 3. Strict Structure Validation per line
        $lines = explode("\n", $content);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line))
                continue;

            // Regex breakdown:
            // ^<meta\s+                         : Starts with <meta and loop
            // (?:[^>"\']|"[^"]*"|\'[^\']*\')*   : Matches safe chars OR complete quoted strings (allows > inside quotes)
            // >$                                : Ends with closing bracket
            if (!preg_match('/^<meta\s+(?:[^>"\']|"[^"]*"|\'[^\']*\')*>$/i', $line)) {
                return false;
            }
        }

        return true;
    }

    public function renderForm()
    {
        $fields_form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Settings'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'textarea',
                        'label' => $this->l('Meta Tag HTML'),
                        'name' => 'CUSTOMMETATAG_CONTENT',
                        'desc' => $this->l('Enter full HTML meta tags. One per line. Example: <meta name="robots" content="noindex">. Only <meta> tags are allowed.'),
                        'cols' => 60,
                        'rows' => 10,
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitCustomMetaTag';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false) .
            '&configure=' . $this->name .
            '&tab_module=' . $this->tab .
            '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        // Multistore support: load value for current shop context
        $helper->tpl_vars = [
            'fields_value' => [
                'CUSTOMMETATAG_CONTENT' => Configuration::get('CUSTOMMETATAG_CONTENT'),
            ],
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$fields_form]);
    }

    public function hookDisplayHeader()
    {
        // Retrieve sanitized content
        $metaContent = Configuration::get('CUSTOMMETATAG_CONTENT');

        if (empty($metaContent)) {
            return;
        }

        // Pass to Smarty
        $this->context->smarty->assign([
            'custom_meta_tag' => $metaContent,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/header.tpl');
    }
}
