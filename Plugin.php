<?php
/** 
 * Sitemap自动生成插件|xml|txt
 * 
 * @package Sitemap
 * @author lrsigs 
 * @version 1.0.0
 * @link https://github.com/FocusCmy
 **/

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

class Sitemap_Plugin implements Typecho_Plugin_Interface
{
    public static function activate()
    {
        // 路由 -> 类名 'Sitemap_Action' 必须存在且可加载
        Helper::addRoute('sitemap_txt', '/sitemap.txt', 'Sitemap_Action', 'txt');
        Helper::addRoute('sitemap_xml', '/sitemap.xml', 'Sitemap_Action', 'xml');
        return _t('Sitemap 插件已启用：/sitemap.txt 与 /sitemap.xml 可用。');
    }

    public static function deactivate()
    {
        Helper::removeRoute('sitemap_txt');
        Helper::removeRoute('sitemap_xml');
    }

    public static function config(Typecho_Widget_Helper_Form $form)
    {
        // 可选：添加一个“生成物理文件”的按钮
        $btn = new Typecho_Widget_Helper_Form_Element_Submit('save_to_disk', null, _t('生成物理文件（覆盖根目录 sitemap.xml / sitemap.txt）'));
        $form->addInput($btn);
    }

    public static function personalConfig(Typecho_Widget_Helper_Form $form) {}
}

/**
 * 路由处理类
 * 必须实现 action()（哪怕是空的），否则会报你看到的那个错误
 */
class Sitemap_Action extends Typecho_Widget implements Widget_Interface_Do
{
    /** 接口要求的方法（留空即可） */
    public function action() {}

    /** 动态输出 /sitemap.txt */
    public function txt()
    {
        header('Content-Type: text/plain; charset=UTF-8');
        foreach ($this->getPosts() as $row) {
            echo $row['url'] . "\n";
        }
        exit;
    }

    /** 动态输出 /sitemap.xml */
    public function xml()
    {
        header('Content-Type: application/xml; charset=UTF-8');

        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";

        foreach ($this->getPosts() as $row) {
            echo "  <url>\n";
            echo "    <loc>" . htmlspecialchars($row['url'], ENT_XML1 | ENT_COMPAT, 'UTF-8') . "</loc>\n";
            echo "    <lastmod>" . date('c', $row['created']) . "</lastmod>\n";
            echo "    <changefreq>weekly</changefreq>\n";
            echo "    <priority>0.6</priority>\n";
            echo "  </url>\n";
        }

        echo "</urlset>";
        exit;
    }

    /**
     * 可选：生成物理文件（手动调用，或在设置保存时调用）
     * 写入到 Typecho 根目录（与 index.php 同级）
     */
    public static function generatePhysicalFiles()
    {
        $self = new self(null, null); // 简单实例化以复用 getPosts()
        $posts = $self->getPosts();
        $root  = rtrim(__TYPECHO_ROOT_DIR__, '/') . '/';

        // TXT
        $txt = '';
        foreach ($posts as $row) $txt .= $row['url'] . "\n";
        file_put_contents($root . 'sitemap.txt', $txt);

        // XML
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($posts as $row) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($row['url'], ENT_XML1 | ENT_COMPAT, 'UTF-8') . "</loc>\n";
            $xml .= "    <lastmod>" . date('c', $row['created']) . "</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.6</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>";
        file_put_contents($root . 'sitemap.xml', $xml);
    }

    /** 获取所有已发布文章 */
    private function getPosts()
    {
        $db = Typecho_Db::get();
        $options = Typecho_Widget::widget('Widget_Options');

        $rows = $db->fetchAll(
            $db->select()->from('table.contents')
               ->where('type = ?', 'post')
               ->where('status = ?', 'publish')
               ->order('created', Typecho_Db::SORT_DESC)
        );

        $out = [];
        foreach ($rows as $row) {
            // 生成文章永久链接
            $row['url'] = Typecho_Router::url('post', $row, $options->index);
            $out[] = $row;
        }
        return $out;
    }
}

/**
 * 在插件设置保存时，如果点击了按钮，则生成物理文件
 * 注意：这个钩子写在同一文件中，确保类已加载
 */
Typecho_Plugin::factory('Widget_Plugins_Config')->config = function($pluginName) {
    if ($pluginName === 'Sitemap' && isset($_POST['save_to_disk'])) {
        Sitemap_Action::generatePhysicalFiles();
        echo '<div class="message success">已生成 sitemap.xml / sitemap.txt 到站点根目录。</div>';
    }
};
