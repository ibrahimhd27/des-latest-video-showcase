# DES Latest Video Showcase

A WordPress plugin that shows the newest videos of your YouTube channels and keeps them up to date by itself. No API key. It can also move one category out of the main blog feed into its own showcase.

[Türkçe](#türkçe)

![Showcase with a string of beads and the newest video](docs/screenshot-front.png)

## Install

1. Download the ZIP from the releases page.
2. In WordPress, open **Plugins → Add Plugin → Upload Plugin**, choose the ZIP and activate it.
3. Open **Settings → Video Showcase**, write `@yourchannel` and press **Add channel**.
4. Add the block **Latest channel videos** or **Category showcase** where you want it.

![Settings page](docs/screenshot-settings.png)

Needs WordPress 6.3 and PHP 7.4 or newer.

## Shortcodes

| Shortcode | Options |
|---|---|
| `[des_videos]` | `channel` (channel ID, empty for all), `type` (`long`, `shorts`, `all`), `count` (1–12), `title` (`yes`/`no`), `date` (`yes`/`no`) |
| `[des_showcase]` | `category` (slug or ID), `count` (1–12), `look` (`beads`, `plain`), `heading`, `more` (`yes`/`no`) |

## Good to know

- The plugin checks once a day by default, with the first visit after the hour you chose. **Check now** looks at once.
- When YouTube does not answer, the last known videos stay and the plugin tries again in an hour.
- Full videos and Shorts are told apart with lists that YouTube does not document. If those lists disappear, the plugin filters the general feed, which holds the 15 newest uploads.
- Hiding a category changes only the main blog feed. Whether your slider still shows those posts depends on the theme.
- Preview pictures come from `i.ytimg.com`. The player loads from `youtube-nocookie.com` after a click.
- Support is limited; please open an issue with your WordPress, PHP and theme versions.

Not made or endorsed by YouTube or Google. License: [GPL-2.0-or-later](LICENSE).

---

## Türkçe

YouTube kanallarınızın en yeni videolarını sitenizde gösteren ve kendiliğinden güncelleyen WordPress eklentisi. API anahtarı gerekmez. İsterseniz bir kategoriyi ana akıştan çıkarıp kendi vitrininde listeler.

![Sitedeki görünüm](docs/screenshot-front-tr.png)

![Ayar sayfası](docs/screenshot-settings-tr.png)

### Kurulum

1. Yayınlar (Releases) sayfasından ZIP dosyasını indirin.
2. WordPress'te **Eklentiler → Eklenti Ekle → Eklenti Yükle** bölümünden ZIP'i seçip etkinleştirin.
3. **Ayarlar → Video Vitrini** sayfasında `@kanaladiniz` yazıp **Kanal ekle**'ye basın.
4. **Kanalın son videoları** ya da **Kategori vitrini** bloğunu istediğiniz yere ekleyin.

WordPress 6.3 ve PHP 7.4 ya da daha yenisi gerekir.

### Bilmeniz gerekenler

- Eklenti günde bir kez, seçtiğiniz saatten sonraki ilk ziyarette kontrol eder. **Şimdi kontrol et** düğmesi hemen bakar.
- YouTube yanıt vermezse son bilinen videolar kalır, eklenti bir saat sonra yeniden dener.
- Uzun videolar ile Shorts, YouTube'un resmî olarak belgelemediği listelerle ayrılır. Bu listeler kalkarsa eklenti en yeni 15 videoluk genel listeyi süzer.
- Kategori gizleme yalnız ana akışı değiştirir. Manşetin o yazıları göstermeyi sürdürmesi temaya bağlıdır.
- Destek sınırlıdır. Sorun bildirirken WordPress, PHP ve tema sürümünüzü yazın.
