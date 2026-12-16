<?php

namespace Crayon\Utils;

class ContentSplitter {

    /**
     * Retrieve the post content splitted by more tags.
     *
     * @param null|int $limit_splitting Limit splitting of sections to a defined number.
     *
     * @return string[]
     */
    public static function get_the_content($limit_splitting = null) {
        /** @var \WP_Post $post */
        $post = get_post();

        if (post_password_required($post)) {
            return get_the_password_form($post);
        }

        $content = $post->post_content;

        if (preg_match('/<!--more(.*?)?-->/', $content, $matches)) {
            if ($limit_splitting) {
                $content = explode($matches[0], $content, $limit_splitting);
            } else {
                $content = explode($matches[0], $content);
            }
        } else {
            $content = array($content);
        }

        foreach ($content as &$c) {
            $c = apply_filters('the_content', $c);
            $c = str_replace(']]>', ']]&gt;', $c);
        }

        return $content;
    }
}
