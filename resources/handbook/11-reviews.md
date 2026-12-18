Создай контроллер:

```powershell
php artisan make:controller ReviewController
```

Файл `app/Http/Controllers/ReviewController.php` (заменяем целиком):

```php
<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Application $application)
    {
        // 1. Своя ли заявка.
        if ((string) $application->{config('site.application.user_fk')}
            !== (string) $request->user()->getKey()) {
            abort(403, 'Это чужая заявка.');
        }

        // 2. Статус уже менял администратор, отзыва ещё нет.
        if (! $application->canReview()) {
            return back()->withErrors([
                'review' => 'Отзыв можно оставить один раз и после смены статуса.',
            ]);
        }

        $max = (int) (config('site.review.max') ?? 255);

        $data = $request->validate([
            'text' => ['required', 'string', 'min:10', 'max:' . $max],
        ], [
            'text.min' => 'Отзыв — минимум 10 символов.',
            'text.max' => 'Отзыв не длиннее ' . $max . ' символов.',
        ]);

        $review = new Review();
        $review->{config('site.review.application_fk')} = $application->getKey();
        $review->{config('site.review.text')} = $data['text'];

        if (config('site.review.date')) {
            $review->{config('site.review.date')} = now();
        }

        $review->save();

        return back()->with('success', 'Спасибо, отзыв сохранён.');
    }
}
```

**Проверка (сценарий КИМ):**

1. Новая заявка → формы отзыва нет.
2. Админ сменил статус → форма появилась.
3. Отзыв отправлен → сохранился, форма исчезла.
4. Вторая попытка → ошибка, а не дубль.
5. Чужая заявка в адресе → 403.
