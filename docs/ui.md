# Themes and form controls

Set `APP_THEME` and `ADMIN_THEME` independently to `paper` or `midnight`. Existing installations without an admin setting inherit their frontend theme. Apply settings through the usual deployment update. Both palettes share responsive sizing, logical spacing for RTL, native focus controls and system fonts. Public examples live at `/en/controls` and `/ar/controls`. The authenticated library lives at `/admin/media`.

A public controller calls `View::render` as usual. For a protected administration page pass `admin: true` after its view data. This selects the admin palette and its template override directory. Authentication and authorization belong to the controller.

## Rendering a field

```php
use Zi\Field;

echo Field::render('tel', 'phone', $copy['phone'], [
    'value' => $storedPhone,
    'help' => $copy['phone_help'],
    'error' => $errors['phone'] ?? '',
]);
echo Field::render('select', 'locale', $copy['language'], [
    'choices' => ['en' => 'English', 'ar' => 'العربية'],
    'value' => $locale,
]);
```

Available types include text, tel, email, url, search, date, time, number, select, checkbox, textarea and file. All fields accept a label, id, help, error, required and disabled options. For repeated fields provide a unique id. Checkboxes use the checked option and submit 1 when selected. File fields accept an accept option with comma-separated MIME types or extensions. The renderer escapes labels, values, options and messages. Pass raw text to it and render the returned HTML directly.

The phone field uses a telephone keyboard and stores the submitted string as entered. Local prefixes, international prefixes, Unicode digits, extensions and short codes remain intact. Persist phone input in a text column. Applications that need dialable numbers should collect the dialing region and apply their own validation before dialing.

## Upload behavior

The media form uses the shared file field. Each uploading field declares its own MIME-to-extension map. Use the same server-owned field definition in the view and in the POST handler. The media script activates on forms with `data-upload`, sends the file and CSRF token on selection, displays transfer progress, then refreshes the library after a successful save. Validation messages appear alongside the form. The Upload button submits a regular multipart POST when JavaScript is disabled. See [media configuration](media.md) for storage and image processing.

For example, define a PDF-only invoice input in your module:

```php
return new \Zi\FileInput('invoice', ['application/pdf' => 'pdf']);
```

Load that definition as `$input` in both entry points. In the view use `echo $input->render('Invoice', ['required' => true]);`. After authorization and CSRF validation in the handler use `(new \Modules\Media\Upload())->decode($input, $_FILES)` to obtain the storage name, MIME type and bytes. A second input can use different formats, byte limits and image dimensions on the same form.

The public gallery only exercises native controls in the browser. It has no submit endpoint. For a new upload endpoint use the authenticated media module as the working example and enforce the application's own access rules.
