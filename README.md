# BirchSeek for Statamic

Receives articles from [BirchSeek](https://birchseek.com) and saves them as Statamic entries. BirchSeek
writes SEO articles and checks each claim against its source. Article delivery needs a paid BirchSeek
plan.

Statamic 6, PHP 8.3 or later. Your site must use https.

## Install

```sh
composer require birchseek/statamic-birchseek
```

1. In the control panel, open **Addons > BirchSeek** and copy the endpoint URL.
2. In BirchSeek, add a **Webhook** connector with that URL. BirchSeek shows a signing secret.
3. In Statamic, paste the secret. On the **New articles** tab, select the collection, and save.
4. In BirchSeek, click **Send a test**.

## What it saves

| BirchSeek | Statamic |
| --- | --- |
| Title | `title` |
| Address | Slug. A taken slug gets a number |
| Text | The first Bard or Markdown field |
| Images in the text | Assets, in the folder `birchseek` |
| YouTube video | Markdown: the player. Bard: the first set with a Video field, or a link when there is none |
| Excerpt | `excerpt`, `summary`, `teaser` or `intro` |
| Featured image and alt text | `featured_image`, `hero_image`, `cover_image`, `image` or `thumbnail` |
| Tags | `tags` or `topics`. A term that does not exist is made |
| SEO title and description | SEO Pro, when it is installed. Also `seo_title` and `seo_description`, or `meta_title` and `meta_description` |
| Publish date | The date of the entry, when the collection has dates |
| Language | The site with the same locale, on a multi-site |
| Structured data | JSON-LD in the head of the page |

The text from BirchSeek starts with the title as an h1. The add-on takes this heading out, because the
page already has the title. It keeps a different h1.

The add-on uses the fields that your blueprint has. When it selects the wrong one, type the handle on the
**Fields** tab.

The add-on puts the structured data in the page of the entry. Your templates need no change. It also adds
the meta description, the canonical link and the Open Graph tags that the page does not have. Turn off
**Add missing meta tags** to stop this. It does not change the `<title>` of the page: use SEO Pro or your
SEO title field in the layout.

New articles are drafts. Turn on **Publish at once** to change this.

## Updates of an article

BirchSeek sends an article again after a refresh. The add-on then replaces the title, the text, the
excerpt, the images, the SEO fields and the structured data. It keeps the status, the author, the terms,
the slug, the date and each other field. When you delete the entry, the next delivery makes it again.

The entry keeps the BirchSeek article ID in `birchseek_id`, and the data for the page head in
`birchseek_page`.

## Security

- A request needs a valid HMAC-SHA256 signature that is not older than 5 minutes.
- The add-on downloads images from `api.birchseek.com` only: https, no redirects, 10 MB at most, and only
  WebP, PNG, JPEG, GIF or AVIF. It makes no other external request.
- `resources/addons/birchseek.yaml` has the secret encrypted with your `APP_KEY`, so the file can be in
  Git. When you change the key, or use another key on another server, type the secret again there.
- The control panel does not show the saved secret.

The list of the last 100 deliveries is in `storage/statamic/addons/birchseek`.

## Problems

**Last delivery** on the settings page shows the result of the last article. Laravel writes the details to
its log.

- `401`: the secret is not the one of this connector, or the clock of the server is wrong.
- An image still has an `api.birchseek.com` address: the copy failed. The next delivery tries again.
- The page does not change after an update: clear the static cache, or add an invalidation rule for the
  collection.

## Development

```sh
composer install
composer test
composer lint
```

To send a signed article to your site, use `tools/deliver.mjs` of
[birchseek/integrations](https://github.com/birchseek/integrations).

For a release, change the version in `src/Webhook/Receiver.php` and push a tag.

Mail security reports to contact@birchseek.com. Do not open a public issue.

MIT.
