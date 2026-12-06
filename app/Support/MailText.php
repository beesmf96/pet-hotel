<?php

namespace App\Support;

/**
 * Text one user typed, made safe to put in an email another user reads.
 *
 * Mail lines are Markdown. Laravel already escapes HTML and drops
 * javascript: links, but a guest could still write [Pay here](https://...)
 * or an image in their notes and have it show as a real link or a tracking
 * pixel in the hotel owner's email. Escaping the brackets and angle
 * brackets leaves the text readable and stops it becoming a link.
 */
class MailText
{
    public static function plain(string $text): string
    {
        // Backslash first, so the escapes added below are not escaped again.
        return str_replace(['\\', '[', ']', '<', '>'], ['\\\\', '\\[', '\\]', '\\<', '\\>'], $text);
    }
}
