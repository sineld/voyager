<?php

namespace TCG\Voyager\Http\Controllers\ContentTypes;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use TCG\Voyager\Support\SafeUpload;

abstract class BaseType
{
    /**
     * @var Request
     */
    protected $request;

    /**
     * @var
     */
    protected $slug;

    /**
     * @var
     */
    protected $row;

    /**
     * @var
     */
    protected $options;

    /**
     * Password constructor.
     *
     * @param Request $request
     * @param $slug
     * @param $row
     */
    public function __construct(Request $request, $slug, $row, $options)
    {
        $this->request = $request;
        $this->slug = $slug;
        $this->row = $row;
        $this->options = $options;
    }

    /**
     * @return mixed
     */
    abstract public function handle();

    /**
     * Refuse uploads the web server could execute once stored (CVE-2024-55417).
     *
     * The stored name keeps the client's extension, so the client's file name is checked.
     *
     * @param UploadedFile[] $files
     *
     * @throws ValidationException
     */
    protected function ensureAllowedFileNames(array $files)
    {
        foreach ($files as $file) {
            if (!SafeUpload::isAllowedFileName($file->getClientOriginalName())) {
                throw ValidationException::withMessages([
                    $this->row->field => __('voyager::media.error_extension_not_allowed'),
                ]);
            }
        }
    }

    /**
     * Resize keeping the aspect ratio, like tcg/voyager 1.x did with `aspectRatio()`.
     *
     * A null width or height is derived from the other one. With both set, the image fits
     * inside the box. `upsize: false` in the field options prevents enlarging.
     *
     * @param \Intervention\Image\Interfaces\ImageInterface $image
     * @param int|null $width
     * @param int|null $height
     *
     * @return \Intervention\Image\Interfaces\ImageInterface
     */
    protected function scaleKeepingRatio($image, $width, $height)
    {
        // The options may carry the string 'null' or 0: both mean "derive from the other side".
        $width = is_numeric($width) && $width > 0 ? (int) $width : null;
        $height = is_numeric($height) && $height > 0 ? (int) $height : null;

        if (isset($this->options->upsize) && !$this->options->upsize) {
            return $image->scaleDown($width, $height);
        }

        return $image->scale($width, $height);
    }

    /**
     * Extension handed to Intervention's encodeByExtension().
     *
     * Intervention 3 has no encoder for `jfif` (v2 treated it as JPEG), so uploading a
     * `.jfif` file raised EncoderException. The stored file keeps its original extension.
     *
     * @param \Illuminate\Http\UploadedFile $file
     *
     * @return string
     */
    protected function encodingExtension($file)
    {
        $extension = strtolower($file->getClientOriginalExtension());

        return in_array($extension, ['jfif', 'jpe'], true) ? 'jpg' : $extension;
    }
}
