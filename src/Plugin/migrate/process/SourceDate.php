<?php

namespace Drupal\meal_planner\Plugin\migrate\process;

use DateTimeImmutable;
use DateTimeZone;
use Drupal\migrate\MigrateException;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Converts a source date to a Drupal datetime field value in UTC.
 *
 * @MigrateProcessPlugin(
 *   id = "meal_planner_source_date"
 * )
 */
class SourceDate extends ProcessPluginBase {

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    $value = trim((string) $value);
    if ($value === '') {
      return NULL;
    }

    $source_timezone = $this->configuration['source_timezone'] ?? 'UTC';
    try {
      $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        $value,
        new DateTimeZone($source_timezone)
      );
    }
    catch (\Exception $exception) {
      throw new MigrateException(sprintf('Invalid source timezone "%s".', $source_timezone), 0, $exception);
    }

    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count']))) {
      throw new MigrateException(sprintf('Invalid source date "%s"; expected YYYY-MM-DD HH:MM:SS.', $value));
    }

    return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s');
  }

}
