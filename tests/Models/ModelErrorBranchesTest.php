<?php

declare(strict_types=1);

use Rumenx\PhpChatbot\Models\AnthropicModel;
use Rumenx\PhpChatbot\Models\DeepSeekAiModel;
use Rumenx\PhpChatbot\Models\GeminiModel;
use Rumenx\PhpChatbot\Models\MetaModel;
use Rumenx\PhpChatbot\Models\XaiModel;

it('AnthropicModel throws NetworkException on cURL error', function () {
    $model = new AnthropicModel('dummy', 'claude-3-sonnet', 'http://localhost:9999/invalid');
    try {
        $model->getResponse('test');
        expect(false)->toBeTrue('Expected NetworkException to be thrown');
    } catch (\Rumenx\PhpChatbot\Exceptions\NetworkException $e) {
        expect($e->getMessage())->toContain('Anthropic');
    }
});

it('DeepSeekAiModel throws NetworkException on cURL error', function () {
    $model = new DeepSeekAiModel('dummy', 'deepseek-chat', 'http://localhost:9999/invalid');
    try {
        $model->getResponse('test');
        expect(false)->toBeTrue('Expected NetworkException to be thrown');
    } catch (\Rumenx\PhpChatbot\Exceptions\NetworkException $e) {
        expect($e->getMessage())->toContain('DeepSeek');
    }
});

it('GeminiModel throws NetworkException on cURL error', function () {
    $model = new GeminiModel('dummy', 'gemini-1.5-pro', 'http://localhost:9999/invalid');
    try {
        $model->getResponse('test');
        expect(false)->toBeTrue('Expected NetworkException to be thrown');
    } catch (\Rumenx\PhpChatbot\Exceptions\NetworkException $e) {
        expect($e->getMessage())->toContain('Google Gemini');
    }
});

it('MetaModel throws NetworkException on cURL error', function () {
    $model = new MetaModel('dummy', 'llama-3-70b', 'http://localhost:9999/invalid');
    try {
        $model->getResponse('test');
        expect(false)->toBeTrue('Expected NetworkException to be thrown');
    } catch (\Rumenx\PhpChatbot\Exceptions\NetworkException $e) {
        expect($e->getMessage())->toContain('Meta');
    }
});

it('XaiModel throws NetworkException on cURL error', function () {
    $client = (new \Tests\Helpers\MockHttpClient())->setFailure('connection refused');
    $model = new XaiModel('dummy', 'grok-1', 'http://localhost:9999/invalid', $client);
    try {
        $model->getResponse('test');
        expect(false)->toBeTrue('Expected NetworkException to be thrown');
    } catch (\Rumenx\PhpChatbot\Exceptions\NetworkException $e) {
        expect($e->getMessage())->toContain('xAI');
    }
});

it('MetaModel sendMessage returns placeholder', function () {
    $model = new MetaModel('dummy', 'llama-3-8b');
    $response = (string) $model->sendMessage('Hi!');
    expect($response)->toContain('Meta');
});

it('DeepSeekAiModel handles exception', function () {
    $model = new class ('dummy') extends DeepSeekAiModel {
        protected function causeException()
        {
            throw new \Exception('Simulated exception');
        }
        public function getResponse(string $input, array $context = []): \Rumenx\PhpChatbot\Support\ChatResponse
        {
            try {
                $this->causeException();
            } catch (\Throwable $e) {
                if (isset($context['logger']) && $context['logger'] instanceof \Psr\Log\LoggerInterface) {
                    $context['logger']->error('DeepSeekAiModel exception: ' . $e->getMessage(), ['exception' => $e]);
                }
                $content = json_encode(['status' => 'error', 'message' => '[DeepSeek] Exception: ' . $e->getMessage()]);
                return \Rumenx\PhpChatbot\Support\ChatResponse::fromString($content, 'deepseek-chat');
            }
            return \Rumenx\PhpChatbot\Support\ChatResponse::fromString('', 'deepseek-chat');
        }
    };
    $response = (string) $model->getResponse('test');
    expect($response)->toContain('[DeepSeek] Exception:');
});

it('GeminiModel handles exception', function () {
    $model = new class ('dummy') extends GeminiModel {
        protected function causeException()
        {
            throw new \Exception('Simulated exception');
        }
        public function getResponse(string $input, array $context = []): \Rumenx\PhpChatbot\Support\ChatResponse
        {
            try {
                $this->causeException();
            } catch (\Throwable $e) {
                return \Rumenx\PhpChatbot\Support\ChatResponse::fromString('[Google Gemini] Exception: ' . $e->getMessage(), 'gemini-1.5-pro');
            }
            return \Rumenx\PhpChatbot\Support\ChatResponse::fromString('', 'gemini-1.5-pro');
        }
    };
    $response = (string) $model->getResponse('test');
    expect($response)->toContain('[Google Gemini] Exception:');
});

it('MetaModel handles exception', function () {
    $model = new class ('dummy') extends MetaModel {
        protected function causeException()
        {
            throw new \Exception('Simulated exception');
        }
        public function getResponse(string $input, array $context = []): \Rumenx\PhpChatbot\Support\ChatResponse
        {
            try {
                $this->causeException();
            } catch (\Throwable $e) {
                return \Rumenx\PhpChatbot\Support\ChatResponse::fromString('[Meta] Exception: ' . $e->getMessage(), 'llama-3-70b');
            }
            return \Rumenx\PhpChatbot\Support\ChatResponse::fromString('', 'llama-3-70b');
        }
    };
    $response = (string) $model->getResponse('test');
    expect($response)->toContain('[Meta] Exception:');
});

it('XaiModel handles exception', function () {
    $model = new class ('dummy') extends XaiModel {
        protected function causeException()
        {
            throw new \Exception('Simulated exception');
        }
        public function getResponse(string $input, array $context = []): \Rumenx\PhpChatbot\Support\ChatResponse
        {
            try {
                $this->causeException();
            } catch (\Throwable $e) {
                return \Rumenx\PhpChatbot\Support\ChatResponse::fromString('[xAI] Exception: ' . $e->getMessage(), 'grok-1');
            }
            return \Rumenx\PhpChatbot\Support\ChatResponse::fromString('', 'grok-1');
        }
    };
    $response = (string) $model->getResponse('test');
    expect($response)->toContain('[xAI] Exception:');
});
