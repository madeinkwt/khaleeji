<?php

namespace App\Models\Concerns;

trait Bilingual
{
    /** Return the field in the current locale, falling back to the other language. */
    public function tr(string $field): ?string
    {
        $locale = app()->getLocale() === 'en' ? 'en' : 'ar';
        $other = $locale === 'en' ? 'ar' : 'en';

        return $this->{$field.'_'.$locale} ?: $this->{$field.'_'.$other};
    }
}
