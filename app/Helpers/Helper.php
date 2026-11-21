<?php
if (!function_exists('formatDate')) {
    function formatDate($date)
    {
        $format = explode("/", $date);
        $day = array_shift($format);
        $year = array_pop($format);
        $month = implode(" ", $format);
        $dateFormat = $year . "-" . $month . "-" . $day;
        return $dateFormat;
    }
}

if (!function_exists('formatPrice')) {
    function formatPrice($price)
    {
        $str_price_format = Str::replace([' ', '₫', '.'], '', $price);
        return $str_price_format;
    }
}

if (!function_exists('versionResource')) {
    function versionResource($path)
    {
        return  asset($path . "?v=" . config("app.resourceVersion"));
    }
}

if (!function_exists('saveFileSource')) {
    function saveFileSource($file)
    {
        $fileName = $file->getClientOriginalName();
        $getName = current(explode('.', $fileName));
        $fileNameConvert = Str::slug($getName) . '.' . $file->getClientOriginalExtension();
        $folder = uniqid();
        Storage::putFileAs('tmp/' . $folder, $file, $fileNameConvert);
        $response = ['folder' => $folder, 'fileName' => $fileNameConvert];
        return $response;
    }
}

if (!function_exists('saveImagesCK')) {
    function saveImagesCK($file)
    {
        $fileName = $file->getClientOriginalName();
        $getName = current(explode('.', $fileName));
        $fileNameConvert = Str::slug($getName) . '.' . $file->getClientOriginalExtension();
        Storage::putFileAs('public/content/', $file, $fileNameConvert);
        $url = asset('storage/content/' . $fileNameConvert);
        $response = ['url' => $url, 'fileName' => $fileNameConvert];
        return $response;
    }
}

if (!function_exists('deleteImageFileDrive')) {
    function deleteImageFileDrive($path)
    {
        Storage::cloud()->delete($path);
        return true;
    }
}

if (!function_exists('moveFileSource')) {
    function moveFileSource($folder, $folderMove, $fileName)
    {
        Storage::move('tmp/' . $folder, 'public/' . $folderMove . '/' . $folder);
        return $folderMove . '/' . $folder . '/' . $fileName;
    }
}

if (!function_exists('removeFileSource')) {
    function removeFileSource($folder, $target)
    {
        if ($target) {
            Storage::deleteDirectory('public/' . $folder);
        } else {
            Storage::deleteDirectory('tmp/' . $folder);
        }
    }
}

if (!function_exists('getFolderForDestroyFile')) {
    function getFolderForDestroyFile($folder)
    {
        $folderFormat = explode('/', $folder);
        return $folderFormat[0] . '/' . $folderFormat[1];
    }
}

// ===================== NGÔN NGỮ (EN / VI) =====================

if (!function_exists('is_vi')) {
    function is_vi(): bool
    {
        return app()->getLocale() === 'vi';
    }
}

if (!function_exists('lroute')) {
    /** route() theo ngôn ngữ hiện tại: trang công khai có bản /vi thì trả về bản /vi */
    function lroute(string $name, array $params = []): string
    {
        return (is_vi() && \Illuminate\Support\Facades\Route::has('vi.' . $name))
            ? route('vi.' . $name, $params)
            : route($name, $params);
    }
}

if (!function_exists('locale_switch_url')) {
    /** Link cho nút chuyển ngôn ngữ: giữ nguyên trang hiện tại, thêm ?lang= (middleware SetLocale xử lý) */
    function locale_switch_url(string $locale): string
    {
        $query = array_merge(request()->query(), ['lang' => $locale]);

        return url()->current() . '?' . http_build_query($query);
    }
}

if (!function_exists('fmt_date')) {
    /** Ngày theo ngôn ngữ: EN "Dec 05, 2026" — VI "05/12/2026" */
    function fmt_date($date): string
    {
        if (!$date) {
            return '';
        }
        $date = $date instanceof \Carbon\CarbonInterface ? $date : \Carbon\Carbon::parse($date);

        return is_vi() ? $date->format('d/m/Y') : $date->format('M d, Y');
    }
}

