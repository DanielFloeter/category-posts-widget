<!-- Arbeitsdokument / Vorschau der Seite
     https://tiptoppress.com/category-posts-widget/documentation/
     Änderungen hier machen, danach in documentation.html übertragen.
     Vorgehen und Werkzeuge: im Repo der Pro-Version unter docs/wordpress/ (HOWTO.md, tools/).
     Reihenfolge und Namen wie in der Seitenleiste des Blocks (src/edit.js). -->

# Documentation

Category Posts

## Getting started

Add the block **Category Posts** with the block inserter. You find it in the category *Widgets* or by searching for "category" or "recent posts".

For archive and other templates there is the variation **Category Posts of the Page**. It shows the posts of the page the block is on, with the layout of Category Posts. You find it in the category *Theme*, next to the Query Loop.

The settings are in the block sidebar:

- **Content tab:** Filter and General
- **Settings tab:** Title and Post details
- **Styles tab:** the styles of the title, the list item and each placeholder, and the built-in CSS

WordPress versions without a Content tab show Title, Filter and General in the Settings tab and Post details in the Styles tab.

Each panel shows the most used settings. More settings are in the **⋮ menu** of the panel. Choose a setting there to show it. "Reset all" in the same menu sets the panel back to its defaults.

## Title

The text above the list.

![Title settings](images/title.png)

- **Hide title:** No title is shown.
- **Title:** The text of the title. It can contain placeholders, e.g. for a list in an archive template. Without an archive the placeholders stay empty.

| Placeholder | Description |
|---|---|
| %archive_title% | Title of the archive the list is on, e.g. "Category: News" |
| %archive_name% | The same without prefix, e.g. "News" |

- **Heading level:** Text, H1 to H6.
- **Link the title:** The title becomes a link.
  - **Title link URL:** The address of the link.
  - **Open title link in new tab**

**Note:** How to combine categories in one link you can read [here](https://benohead.com/wordpress-menu-items-combining-multiple-categories/).

## Filter

Here you control which posts are shown, how many and in which order.

![Filter settings](images/filter.png)

### Query type

- **Default:** Shows exactly the posts of the page the list is on, e.g. the posts of a category archive. Use it in archive templates. A single view (post, page, 404) has no posts to take over: use "Matching" or "Custom" there, or place the list in an archive template.
- **Matching:** Shows posts of the category of the page: on a category archive that category, on a post its categories, without the post itself. **Match by category** switches this on; off, the list follows only the settings below. **Exclude child categories** leaves out the posts of the child categories.
- **Custom:** Shows posts based on the settings below only.

Tags, custom taxonomies, post types, authors, dates and the search of the page: [Pro version](https://tiptoppress.com/term-and-category-based-posts-widget/).

![Query type Matching](images/query-type-matching.png)

### Category

The category of the posts, or **All Categories**.

### Order

- **Order By:** Date, Title, Number of comments or Random.
- **Order:** reverses the order, e.g. the oldest posts first.

**Note:** "Random" is more resource demanding. With a page cache the order changes only when the cache is renewed, not with every page load.

### Status

WordPress Default, Published, Scheduled, Private, or a combination of them. With "Scheduled" posts are shown before their publish date.

### Number of posts / Start with post

- **Number of posts to show**
- **Start with post:** 1 starts with the first post, 2 with the second one, and so on. Useful for two lists, where the second one continues the first one.

### Date range

- **Days ago:** posts not older than the given number of days (**Up to**).
- **Between dates:** posts published **After** and **Before** the given dates.

### Exclude current post

On a single post the post itself is not shown in the list.

### Hide posts which have no thumbnail

Only posts with a featured image are shown.

### Start with sticky posts

Sticky posts are shown first.

## General

### No results

What happens if no post matches:

- **Show an empty block:** the title is shown.
- **Hide the block:** nothing is shown.
- **Show text:** the given text is shown. It can contain the placeholders of the title.

### More posts

- **None**
- **Load more:** a button below the list loads the next posts, as many as "Number of posts to show".
  - **Button text** and **Loading text**. The button text can contain placeholders:

| Placeholder | Description |
|---|---|
| %step% | Loaded items |
| %all% | All possible items for the set filter query |

  - **Scroll to the loaded items**
- **Pagination:** links to the next and previous pages of the list.

![More posts](images/more-posts.png)

## Post details

### Template

What each post shows, as placeholders. Click a placeholder to insert it at the cursor position, or type % inside the field. In addition you can use text, HTML and [Dashicons](https://developer.wordpress.org/resource/dashicons/).

![Template](images/template.png)

| Placeholder | Description |
|---|---|
| New line | Line break |
| Empty line | Next line is a paragraph |
| %title% | Post title |
| %thumb% | Post thumbnail possibly wrapped by text |
| %date% | Post publish date |
| %excerpt% | Post excerpt |
| %more-link% | Read more text |
| %author% | Post author |
| %commentnum% | The number of comments to the post |
| %post_tag% | Post tags |
| %category% | Post categories |

Note: [How it works? and Examples.](https://tiptoppress.com/template-arrange-post-details/)

### Item title

- **Item title heading level:** Text, H1 to H6.
- **Item title lines:** the title is cut after this number of lines, with three dots. Empty means no limit.

### Excerpt

- **Excerpt lines:** the excerpt is cut after this number of lines. Empty means no limit.
- **Content:** the excerpt or the full post.

### More link

- **Read more text:** the text of the link to the post. Can be text, HTML and Dashicons.

### Date

- **Date format:** Site date and time, Site date, Reader's local date and time, Reader's local date or PHP style format.
- **PHP style date format:** any combination described on [this page](https://www.php.net/manual/en/function.date.php).
- **Relative date up to:** shows the age of a post, e.g. "3 days", instead of its date while it is not older than this.

### Thumbnail

![Thumbnail settings](images/thumbnail.png)

- **Width** and **Height:** Auto keeps the image ratio.
- **Image size:** sets the width to one of the image sizes of the site, e.g. "Medium (300 px)". The height follows the aspect ratio. "Custom" keeps the width you typed.
- **Aspect ratio:** the ratio of all thumbnails, width to height. The **Crop** button beside it opens the Crop dialog.
  - **Free:** the height stays as it is.
  - **Original:** each image keeps its own ratio.
  - The ratios of WordPress and of the theme, e.g. "Square - 1:1" or "Wide - 16:9".

### Crop dialog

The **Crop** button in the block toolbar or beside "Aspect ratio" opens a dialog like "Edit media" → "Crop": on the left the first thumbnail of the preview with a frame, on the right the aspect ratio.

![Crop dialog](images/crop.png)

- Choose a ratio, or **Free** and drag the edges of the frame for a ratio of your own.
- The frame always stays in the middle: each thumbnail is cut from the middle of its image.
- **Apply** sets the ratio for the thumbnails of all posts in the list.

The button is only there if the template contains %thumb%.
- **Hover effect:** None, Darker, Brighter, Zoom in, Blur or Icon.
- **Post format indicator:** an icon for posts with a post format (video, gallery, …), at a corner or in the center. "HTML without styling" leaves the style to the theme.
- **Do not wrap thumbnail with text:** the text stays beside the image instead of flowing around it.
- **Everything is a link:** the whole post item links to the post.
- **Symbols:** for logos and icons instead of photos. The whole image is scaled to fit instead of filling the space.

## Styles

The Styles tab has a panel for each part of the list: the block title, the list item, each placeholder of the template, and "Load more" or the pagination. A panel is only shown if its part is in the list. The settings apply to this part in all posts of the list.

| Panel | Settings |
|---|---|
| Block title, Title, Date, Author, Number of comments | Text color, Font size, Appearance, Letter case; hover color (not for Date) |
| Excerpt | The same, plus Line height |
| More link | Text styles, plus Background, Padding, Margin and Border: e.g. a button |
| Terms (%category% and %post_tag%) | Text styles and box styles: e.g. badges |
| List item | Background, Padding, Margin and Border |
| Load more, Pagination, Current page | Text and box styles, Justification; Gap between the page numbers of the pagination |

Each panel shows "Font size" (the list item "Margin"). More settings are in its ⋮ menu.

### Pick a style by a click in the preview

While the Styles tab is open, click a part of the list in the preview, e.g. a date. Its panel is highlighted and scrolled into view. All dates of the list get a frame: a change applies to all of them.

![Dates picked by a click in the preview](images/styles-pick.png)

- The first click selects the block. Then click the part.
- A click into a post beside the placeholders picks the list item. So do clicks on thumbnails, shortcodes and empty placeholders.
- In the other tabs a click in the preview does nothing.

### Built-in CSS

The panel **Styles** at the bottom:

- **Disable the built-in CSS:** no CSS of the block. All styling is up to your own CSS.
- **Disable only font styles:** no font styles of the block.
- **Disable Theme's styles:** the classes WordPress adds for themes are left out, so the theme does not style the list.

## Transform into this block

A **Query Loop** can be turned into this block with "Transform" in the block toolbar, if the block can show the same posts.

A **classic widget** of this plugin in a widget area turns into the block the same way.

