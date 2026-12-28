<?php

namespace App\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

class RedactCnic implements ProcessorInterface
{
    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: $this->redact($record->message),
            context: $this->redactValue($record->context),
            extra: $this->redactValue($record->extra),
        );
    }

    private function redact(string $value): string
    {
        return (string) preg_replace('/\b\d{5}-?\d{7}-?\d{1}\b/', '[cnic]', $value);
    }

    /**
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private function redactValue(array $value): array
    {
        $clean = [];

        foreach ($value as $key => $item) {
            if (is_string($key) && str_contains(strtolower($key), 'cnic')) {
                $clean[$key] = '[cnic]';

                continue;
            }

            if (is_array($item)) {
                $clean[$key] = $this->redactValue($item);

                continue;
            }

            $clean[$key] = is_string($item) ? $this->redact($item) : $item;
        }

        return $clean;
    }
}
