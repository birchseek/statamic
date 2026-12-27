# Statamic Marketplace

The rules were read on 2026-12-27: https://statamic.dev/extending/addons#publishing-to-the-marketplace and
https://statamic.com/creator/begin. They ask for a package on Packagist and a seller account. No published
rule allows or forbids an add-on for a paid service. The description names the paid plan in its first
paragraph.

| Field | Text |
| --- | --- |
| Name | BirchSeek |
| Slug | birchseek |
| Composer package | birchseek/statamic-birchseek |
| Price | Free. The add-on costs nothing. The BirchSeek service needs a paid plan |
| Summary | Saves articles from BirchSeek as entries, with images, tags, SEO fields and structured data. |
| Statamic versions | 6 |
| Categories | SEO, Content |
| Repository | https://github.com/birchseek/statamic |
| Documentation | https://github.com/birchseek/statamic#readme |
| Support | https://github.com/birchseek/statamic/issues, contact@birchseek.com |
| Website | https://birchseek.com |
| License | MIT |
| Icon | `icon-512.png` |
| Images | `screenshot-1-connect.png`, `screenshot-2-new-articles.png`, `screenshot-3-fields.png`, `screenshot-4-entry.png` (1440 x 900) |

### Description

This add-on receives articles from [BirchSeek](https://birchseek.com) and saves them as entries. BirchSeek
writes SEO articles and checks each factual claim against the page it cites. Article delivery needs a
BirchSeek account with a paid plan. See https://birchseek.com/pricing/.

What it saves:

- Title, slug, excerpt and text, in a Bard or a Markdown field.
- The featured image and the images of the text as assets, with alt text.
- Tags as terms. A term that does not exist is made.
- SEO title and description in SEO Pro, or in your own fields.
- Structured data (JSON-LD) in the head of the page. Your templates need no change.
- The description, canonical and Open Graph tags that the page does not have. You can turn this off.

You select the collection, the author, a category and the status. The default status is draft, so that you
read each article first.

When BirchSeek refreshes an article, the add-on updates the same entry. It keeps the status, author, terms,
slug and date that you set.

Each request must have a valid signature. The add-on gets images from api.birchseek.com and makes no other
external request. It has no tracking.

### Privacy

The add-on sends no data about your site or your visitors to BirchSeek. The answer to a delivery has the
entry ID, the status and the address of the entry.

### Release notes

First version, for Statamic 6.

## Test without an account

```sh
git clone https://github.com/birchseek/integrations && cd integrations
node tools/deliver.mjs --url https://YOUR-SITE/birchseek/deliver --secret whsec_test --event article
```

Type the same secret on the settings page first.

## Steps

1. Packagist: click **Submit** and give `https://github.com/birchseek/statamic`. The tag `v1.0.0` gives
   the version.
2. Make a seller account at https://statamic.com/creator/begin and connect GitHub. A free product needs
   no bank details.
3. In the seller dashboard, make a product of the type add-on. Fill in the fields above.
4. The product is a draft. Look at the preview, then publish it.

## Package

There is no package file. Packagist builds it from the tag.
