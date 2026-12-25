=== DES Latest Video Showcase ===
Contributors: ibrahimhd27
Tags: youtube, video, channel, shorts, category
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Your newest YouTube videos on your site, updated by itself and without an API key. Plus a showcase for one category.

== Description ==

Write the name of your channel once. The plugin looks for new videos on its own and shows the newest one on your site.

**Latest channel videos**

* No API key and no account: `@channelname` is enough.
* Full videos, Shorts, or both. Shorts do not push your full videos away.
* Several channels, together or each in its own place.
* When YouTube does not answer, the last known video stays. The plugin tries again in an hour.
* Checks run in the background, so visitors do not wait.
* The player loads only when somebody presses play.

**Category showcase**

* Lists the newest posts of one category, with the latest one on top.
* Can keep that category out of the main blog feed. The posts stay published, and most sliders still show them.
* Two looks: a string of beads or a plain list.

Both come as blocks and as shortcodes.

`[des_videos channel="" type="long" count="1" title="yes" date="no"]`
`[des_showcase category="news" count="5" look="beads" heading="News" more="yes"]`

This plugin is not made or endorsed by YouTube or Google.

== External services ==

This plugin uses YouTube, a service of Google.

* Your server asks www.youtube.com for the channel page (when you add a channel), its public video lists, and whether a video may be played on other sites. It sends the channel or video ID. It does not send any data about your visitors.
* When a page shows a video, the visitor's browser loads the preview picture from i.ytimg.com. The browser then sends its IP address to Google, as with any picture from another site.
* When a visitor presses play, the player loads from www.youtube-nocookie.com.

[Terms of service](https://www.youtube.com/t/terms), [privacy policy](https://policies.google.com/privacy).

== Installation ==

1. Upload the ZIP under Plugins → Add Plugin → Upload Plugin and activate it.
2. Open Settings → Video Showcase and add your channel.
3. Add the block "Latest channel videos" or "Category showcase" to a page or a widget area.

== Frequently Asked Questions ==

= My new video is not there yet =

The plugin looks once a day at the hour you chose, with the first visit after that hour. Press "Check now" to look at once. If your site uses a page cache, clear it.

= A video opens YouTube instead of playing on my site =

Its owner turned off playing on other sites.

= The posts still show on my home page =

Your theme probably lists them with its own query, for example in a slider. The plugin changes only the main blog feed.

= How does it tell Shorts from full videos? =

It uses the separate lists that YouTube keeps for each channel. They are not officially documented. If they stop working, the plugin falls back to the general list, which holds only the 15 newest uploads.

== Changelog ==

= 1.0.1 =
* Updated the links to the new GitHub address. No other changes.

= 1.0.0 =
* First version.
