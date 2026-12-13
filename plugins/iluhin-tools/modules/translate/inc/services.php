<?php
/**
 * Translation services: what each one needs, how to connect it and what to expect from it.
 * Help steps use [label](https://...) for links; ilt_rich() turns them into safe HTML.
 *
 * @package   IluhinTranslate
 * @copyright 2026 Ilya Anisimov. All rights reserved.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Service id => description. 'url' is the fixed API address ('' = typed by the user, %s = account id),
 * 'chat' marks the OpenAI chat format, 'tags' are [kind, text] with kind ok, warn or info.
 */
function ilt_services() {
	return array(
		'cloudflare' => array(
			'name'   => 'Cloudflare',
			'title'  => 'Cloudflare Workers AI',
			'about'  => 'Открытые модели в вашем аккаунте Cloudflare. Каждый день даёт бесплатный лимит (10 000 «нейронов»); когда он кончается, перевод ждёт следующего дня. Можно подключить оплату: $0,011 за каждые 1000 нейронов сверх лимита.',
			'tags'   => array( array( 'ok', 'Работает с хостинга в России' ), array( 'ok', 'Бесплатно каждый день' ) ),
			'url'    => 'https://api.cloudflare.com/client/v4/accounts/%s/ai/v1',
			'chat'   => true,
			'key'    => 'API-токен',
			'model'  => '@cf/openai/gpt-oss-120b',
			'models' => array(
				'@cf/openai/gpt-oss-120b' => 'лучшее качество; весь блог на один язык примерно за 12 дней бесплатного лимита',
				'@cf/openai/gpt-oss-20b'      => 'попроще и вдвое экономнее, примерно 6 дней на язык',
				'@cf/google/gemma-3-12b-it'   => 'для арабского, фарси и редких азиатских языков',
			),
			'help'   => array(
				'Войдите в [панель Cloudflare](https://dash.cloudflare.com/). Бесплатного аккаунта достаточно.',
				'Скопируйте ID аккаунта: он есть в адресе любой страницы панели (dash.cloudflare.com/<ID>/…) и в правой колонке страницы [Workers AI](https://dash.cloudflare.com/?to=/:account/ai/workers-ai). Вставьте его в поле «ID аккаунта».',
				'Откройте [API Tokens](https://dash.cloudflare.com/profile/api-tokens), нажмите «Create Token», выберите шаблон «Workers AI» и создайте токен. Вставьте его в поле «API-токен».',
				'Токен показывается один раз. Не публикуйте скриншоты с ним; если он всё же попал на глаза, нажмите «Roll» у токена в том же списке и вставьте новый.',
			),
		),
		'anthropic'  => array(
			'name'   => 'Claude',
			'title'  => 'Claude (Anthropic)',
			'about'  => 'Лучшее качество перевода и бережное отношение к стилю. Оплата по факту: списываются только переведённые слова.',
			'tags'   => array( array( 'warn', 'Не работает с хостинга в России' ), array( 'info', 'Платно' ) ),
			'url'    => '',
			'chat'   => false,
			'key'    => 'Ключ API',
			'model'  => 'claude-opus-5-5',
			'models' => array(
				'claude-opus-5-5'   => 'лучшее качество',
				'claude-sonnet-5-5' => 'дешевле, почти так же хорошо',
				'claude-haiku-5-5'  => 'самая дешёвая',
			),
			'help'   => array(
				'Зарегистрируйтесь в [Claude Console](https://platform.claude.com/). Это кабинет для разработчиков, подписка claude.ai для него не нужна.',
				'Пополните баланс в разделе [Billing](https://platform.claude.com/settings/billing).',
				'Откройте [API Keys](https://platform.claude.com/settings/keys), нажмите «Create Key» и вставьте ключ (начинается с sk-ant-) в поле «Ключ API».',
			),
		),
		'chatgpt'    => array(
			'name'   => 'ChatGPT',
			'title'  => 'ChatGPT (OpenAI)',
			'about'  => 'Модели OpenAI. Оплата по факту, отдельно от подписки ChatGPT Plus.',
			'tags'   => array( array( 'warn', 'Не работает с хостинга в России' ), array( 'info', 'Платно' ) ),
			'url'    => 'https://api.openai.com/v1',
			'chat'   => true,
			'key'    => 'Ключ API',
			'model'  => 'gpt-6.3-astra',
			'models' => array(),
			'help'   => array(
				'Войдите на [platform.openai.com](https://platform.openai.com/) и пополните баланс в разделе [Billing](https://platform.openai.com/settings/organization/billing/overview).',
				'Создайте ключ в [API keys](https://platform.openai.com/api-keys) (начинается с sk-) и вставьте его в поле «Ключ API».',
			),
		),
		'gemini'     => array(
			'name'   => 'Gemini',
			'title'  => 'Google Gemini',
			'about'  => 'Модели Google. Есть бесплатный лимит, для большого сайта нужна оплата в Google Cloud.',
			'tags'   => array( array( 'warn', 'Не работает с хостинга в России' ), array( 'ok', 'Бесплатный лимит' ) ),
			'url'    => 'https://generativelanguage.googleapis.com/v1beta/openai',
			'chat'   => true,
			'key'    => 'Ключ API',
			'model'  => 'gemini-3.8-flash',
			'models' => array(),
			'help'   => array(
				'Войдите в [Google AI Studio](https://aistudio.google.com/) своим аккаунтом Google.',
				'Нажмите «Create API key» на странице [Get API key](https://aistudio.google.com/apikey) и вставьте ключ в поле «Ключ API».',
			),
		),
		'openrouter' => array(
			'name'   => 'OpenRouter',
			'title'  => 'OpenRouter',
			'about'  => 'Сотни моделей разных компаний через один ключ, часть из них бесплатные (оканчиваются на «:free»).',
			'tags'   => array( array( 'warn', 'Отказывает запросам из России' ), array( 'ok', 'Есть бесплатные модели' ) ),
			'url'    => 'https://openrouter.ai/api/v1',
			'chat'   => true,
			'key'    => 'Ключ API',
			'model'  => 'openrouter/auto',
			'models' => array(),
			'help'   => array(
				'Зарегистрируйтесь на [openrouter.ai](https://openrouter.ai/). Для платных моделей пополните [Credits](https://openrouter.ai/settings/credits).',
				'Создайте ключ в [Keys](https://openrouter.ai/settings/keys) (начинается с sk-or-) и вставьте его в поле «Ключ API».',
				'После сохранения в поле «Модель» появится список доступных моделей.',
			),
		),
		'groq'       => array(
			'name'   => 'Groq',
			'title'  => 'Groq',
			'about'  => 'Очень быстрые открытые модели с бесплатным дневным лимитом.',
			'tags'   => array( array( 'warn', 'Отказывает запросам из России' ), array( 'ok', 'Бесплатно каждый день' ) ),
			'url'    => 'https://api.groq.com/openai/v1',
			'chat'   => true,
			'key'    => 'Ключ API',
			'model'  => 'openai/gpt-oss-120b',
			'models' => array(),
			'help'   => array(
				'Войдите на [console.groq.com](https://console.groq.com/).',
				'Создайте ключ на странице [API Keys](https://console.groq.com/keys) (начинается с gsk_) и вставьте его в поле «Ключ API».',
			),
		),
		'openai'     => array(
			'name'   => 'Другой',
			'title'  => 'Другой сервис в формате OpenAI',
			'about'  => 'Любой сервис, который понимает формат OpenAI: DeepSeek, свой сервер и другие. Нужны адрес API, ключ и название модели.',
			'tags'   => array( array( 'ok', 'DeepSeek работает из России' ), array( 'info', 'Обычно платно' ) ),
			'url'    => '',
			'chat'   => true,
			'key'    => 'Ключ API',
			'model'  => 'deepseek-chat',
			'models' => array(),
			'help'   => array(
				'DeepSeek: зарегистрируйтесь на [platform.deepseek.com](https://platform.deepseek.com/), пополните баланс и создайте ключ в [API keys](https://platform.deepseek.com/api_keys).',
				'Адрес API для DeepSeek: https://api.deepseek.com/v1, модель: deepseek-chat.',
				'Для другого сервиса адрес и модель берутся из его документации: адрес обычно оканчивается на /v1.',
			),
		),
		'test'       => array(
			'name'   => 'Тест',
			'title'  => 'Тестовый режим',
			'about'  => 'Без ИИ и без затрат: к тексту просто добавляется метка языка, например «[EN] Привет». Удобно, чтобы проверить, как выглядят страницы на другом языке.',
			'tags'   => array( array( 'info', 'Без ключа' ) ),
			'url'    => '',
			'chat'   => false,
			'key'    => '',
			'model'  => '',
			'models' => array(),
			'help'   => array(),
		),
	);
}

function ilt_service( $id ) {
	$all = ilt_services();
	return isset( $all[ $id ] ) ? $all[ $id ] : $all['test'];
}

/** Service id => short name, for lists and the page header. */
function ilt_providers() {
	return wp_list_pluck( ilt_services(), 'name' );
}

/** Services that speak the OpenAI chat format. */
function ilt_is_openai_style( $provider ) {
	return ! empty( ilt_service( $provider )['chat'] ) && 'test' !== $provider;
}

/** Text with [label](https://...) links -> escaped HTML. */
function ilt_rich( $text ) {
	$parts = preg_split( '#\[([^\]]+)\]\((https://[^)\s]+)\)#u', (string) $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	$out   = '';
	foreach ( $parts as $i => $part ) {
		if ( 0 === $i % 3 ) {
			$out .= esc_html( $part );
		} elseif ( 1 === $i % 3 ) {
			$out .= sprintf( '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url( $parts[ $i + 1 ] ), esc_html( $part ) );
		}
	}
	return $out;
}
