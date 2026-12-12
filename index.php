<?php

	/**
	 * Generate the base pool of numbers (1 to 75) for the current bingo game.
	 *
	 * @return array<int, int>
	 */
	function generate_base(): array
	{
		$pool = range(1, 75);
		return array_combine($pool, $pool);
	}

	/**
	 * Generate a random integer between a defined range using the best available RNG.
	 *
	 * @param int $min
	 * @param int $max
	 * @return int
	 */
	function generate_random(int $min = 1, int $max = 75): int
	{
		if (function_exists('random_int')) {
			return random_int($min, $max);
		}
		if (function_exists('mt_rand')) {
			return mt_rand($min, $max);
		}
		return rand($min, $max);
	}

	/**
	 * Choose a random number from the available base, remove it from the base, and return it.
	 *
	 * @param array<int, int> $base
	 * @return int
	 * @throws \RuntimeException If no numbers remain in the base.
	 */
	function bingo_number(array &$base): int
	{
		if (empty($base)) {
			throw new \RuntimeException('No numbers left in the bingo base.');
		}

		$keys = array_keys($base);
		$randomIndex = generate_random(0, count($keys) - 1);
		$chosenKey = $keys[$randomIndex];
		$chosenNumber = $base[$chosenKey];
		unset($base[$chosenKey]);

		return $chosenNumber;
	}

	/**
	 * Create a standard 75-ball bingo card with B-I-N-G-O column ranges and a FREE center space.
	 *
	 * @return array<string, array<int, int|string>>
	 */
	function generate_card(): array
	{
		$ranges = [
			'B' => [1, 15],
			'I' => [16, 30],
			'N' => [31, 45],
			'G' => [46, 60],
			'O' => [61, 75],
		];

		$card = [];
		foreach ($ranges as $column => [$min, $max]) {
			$columnNumbers = range($min, $max);
			$columnPool = array_combine($columnNumbers, $columnNumbers);
			$card[$column] = [];

			for ($row = 0; $row < 5; $row++) {
				if ($column === 'N' && $row === 2) {
					$card[$column][$row] = 'FREE';
					continue;
				}
				$card[$column][$row] = bingo_number($columnPool);
			}
		}

		return $card;
	}

	/**
	 * Check if all numbers on a card have been called.
	 *
	 * @param array<string, array<int, int|string>> $card
	 * @param array<int, int> $bingo
	 * @return string
	 */
	function check_card(array $card, array $bingo): string
	{
		$cardNumbers = [];
		foreach ($card as $columnValues) {
			foreach ($columnValues as $value) {
				if ($value !== 'FREE') {
					$cardNumbers[] = $value;
				}
			}
		}

		if (empty(array_diff($cardNumbers, $bingo))) {
			return 'Bingo!';
		}

		return 'No match';
	}

	try {
		$bingo = [];
		$base = generate_base();

		echo "<pre>";

		$card = generate_card();
		echo 'Card:<br>';
		echo print_r($card, true);

		// Draw numbers until the card wins or the base is exhausted
		while (!empty($base)) {
			$bingo[] = bingo_number($base);
			if (check_card($card, $bingo) === 'Bingo!') {
				break;
			}
		}

		echo 'Bingo (' . count($bingo) . ' numbers drawn):<br>';
		echo print_r($bingo, true);

		echo 'Check card:<br>';
		echo check_card($card, $bingo);
	} catch (\Throwable $e) {
		http_response_code(400);
		error_log('[' . date('Y-m-d H:i:s') . '] ' . $e . PHP_EOL, 3, 'error.log');
	}