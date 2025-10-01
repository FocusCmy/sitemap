<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

class Sitemap_Action extends Typecho_Widget implements Widget_Interface_Do
{
    // 必须实现（即使为空）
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

    /** 供设置页按钮调用：写入物理文件到站点根目录 */
    public static function generatePhysicalFiles()
    {
        $self  = new self(null, null);
        $posts = $self->getPosts();
        $root  = rtrim(__TYPECHO_ROOT_DIR__, '/') . '/';

        // sitemap.txt
        $txt = '';
        foreach ($posts as $row) $txt .= $row['url'] . "\n";
        file_put_contents($root . 'sitemap.txt', $txt);

        // sitemap.xml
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

    /** 拉取所有已发布文章 */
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
            $row['url'] = Typecho_Router::url('post', $row, $options->index);
            $out[] = $row;
        }
        return $out;
    }
}
