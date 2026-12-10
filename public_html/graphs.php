<?php
$envFile = __DIR__ . '/../private_html/env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;
require_once '../private_html/statistics.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$statistics = allStatistics($conn, 0, PHP_INT_MAX);
$collection_times = array_values(array_unique($statistics ? array_map(fn($stat) => $stat['collection_time'], $statistics) : []));
sort($collection_times, SORT_STRING);
$game_versions = array_values(array_unique($statistics ? array_map(fn($stat) => $stat['game_version'], $statistics) : []));

?>
<!doctype html>
<html lang="en">

<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title>Graphs</title>
	<link rel="stylesheet" href="assets/css/style.css" />
	<style>
		.graphs-and-legend {
			display: flex;
			align-items: start;
			justify-content: center;
			gap: 2rem;
		}

		.graphs {
			display: grid;
			grid-template-columns: 1fr;
			align-items: center;
			justify-content: center;
			gap: 2rem;
			width: 100%;
		}

		.graph {
			width: 100% !important;
		}

		#legend-container {
			display: flex;
			flex-direction: column;
			gap: 0.4rem 1rem;
			padding: 1rem;
			height: 100%;
			max-height: 400px;
			overflow-y: scroll;
			overflow-x: hidden;
			min-width: 200px;
		}

		.legend-item {
			display: inline-flex;
			align-items: center;
			gap: 0.4rem;
			border: 0;
			padding: 0.25rem 0;
			background: transparent;
			color: inherit;
			font: inherit;
			cursor: pointer;
			width: fit-content;
		}

		.legend-item[aria-pressed="false"] {
			opacity: 0.5;
			text-decoration: line-through;
		}

		.legend-visibility-controls {
			display: flex;
			flex-direction: column;
			gap: 0.4rem;
			position: sticky;
			top: 0;
			z-index: 1;
		}

		.legend-visibility-control {
			padding: 0.35rem 0.6rem;
			border: 1px solid currentColor;
			background: var(--base-color, #fff);
			color: inherit;
			font: inherit;
			text-align: left;
			cursor: pointer;
		}

		.legend-swatch {
			width: 1rem;
			height: 0.2rem;
			flex: 0 0 auto;
		}

		@media (max-width: 700px) {
			.graphs {
				grid-template-columns: 1fr;
			}
		}
	</style>
</head>

<body>
    <!-- <?php require __DIR__ . '/includes/maze.php'; ?> -->
	<script
		src="https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.min.js"
		integrity="sha256-PyiPTyaILCa1iTH7WGqbTzA3C13jjWncAFsL0FsI4RM="
		crossorigin="anonymous"></script>

	<!--<div>
		<button id="randomize">Randomize</button>
		<button id="addDataset">Add dataset</button>
		<button id="addData">Add data</button>
		<button id="removeDataset">Remove dataset</button>
		<button id="removeData">Remove data</button>
	</div>-->

	<div class="graphs-and-legend">
		<div id="legend-container" aria-label="Game version series"></div>
		<div class="graphs">
			<canvas class="graph" id="gameVersionDeltaDownloads"></canvas>
			<canvas class="graph" id="gameVersionDownloads"></canvas>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
	<script>
		const statistics = <?php echo json_encode($statistics); ?>;
		const collectionTimes = <?php echo json_encode($collection_times); ?>;
		const gameVersions = <?php echo json_encode($game_versions); ?>;
		let datasets = {};
		let deltaDatasets = {};

		function setupDatasets(versions = gameVersions, times = collectionTimes) {
			datasets = {};
			for (const time of times) {
				const dataForTime = statistics.filter((stat) => stat.collection_time === time);
				for (const version of versions) {
					if (!datasets[version]) datasets[version] = [];
					const statForVersion = dataForTime.find((stat) => stat.game_version === version);
					datasets[version].push(statForVersion ? statForVersion.downloads : 0);
				};
			};
		};

		function setupDeltaDatasets(versions = gameVersions, times = collectionTimes) {
			deltaDatasets = {};
			for (const version of versions) {
				deltaDatasets[version] = [];
				let previousDownloads = null;
				for (const time of times) {
					const statForVersion = statistics.find((stat) => stat.collection_time === time && stat.game_version === version);
					const downloads = statForVersion ? Number(statForVersion.downloads) : 0;
					deltaDatasets[version].push((previousDownloads === null) ? 0 : (downloads - previousDownloads));
					previousDownloads = downloads;
				}
			};
		};

		const latestDownloads = {};
		for (const stat of statistics) {
			const version = stat.game_version;
			const downloads = Number(stat.downloads);
			if (!latestDownloads[version] || (downloads > latestDownloads[version])) latestDownloads[version] = downloads;
		};
		const top3Versions = Object.keys(latestDownloads).sort((a, b) => latestDownloads[b] - latestDownloads[a]).slice(0, 3);

		setupDatasets();
		setupDeltaDatasets();

		const colors = [
			"#e53935",
			"#1e88e5",
			"#43a047",
			"#fb8c00",
			"#8e24aa",
		];

		const totalDownloads = new Chart(document.getElementById("gameVersionDownloads"), {
			type: "line",
			data: {
				labels: collectionTimes,
				datasets: Object.entries(datasets).map(([key, value], index) => ({
					label: key,
					data: value,
					borderColor: colors[index % colors.length],
					backgroundColor: colors[index % colors.length] + "33",
					tension: 0,
					pointStyle: 'circle',
					pointRadius: 0,
					pointHoverRadius: 10
				})),
			},
			options: {
				responsive: true,
				plugins: {
					title: {
						display: true,
						text: "Minecraft Game Version Mod Downloads Over Time",
					},
					legend: {
						display: false,
					}
				},
				interaction: {
					intersect: false,
					mode: 'nearest',
				}
			},
		});

		const deltaDownloads = new Chart(document.getElementById("gameVersionDeltaDownloads"), {
			type: "line",
			data: {
				labels: collectionTimes,
				datasets: Object.entries(deltaDatasets).map(([key, value], index) => ({
					label: key,
					data: value,
					borderColor: colors[index % colors.length],
					backgroundColor: colors[index % colors.length] + "33",
					tension: 0,
					pointStyle: 'circle',
					pointRadius: 0,
					pointHoverRadius: 10
				})),
			},
			options: {
				responsive: true,
				plugins: {
					title: {
						display: true,
						text: "Change In Minecraft Game Version Mod Downloads Over Time",
					},
					legend: {
						display: false,
					}
				},
				interaction: {
					intersect: false,
					mode: 'nearest',
				},
				scales: {
					y: {
						beginAtZero: true
					}
				}
			},
		});

		const legendContainer = document.getElementById('legend-container');
		const legendVisibilityControls = document.createElement('div');
		legendVisibilityControls.className = 'legend-visibility-controls';
		const showAllButton = document.createElement('button');
		showAllButton.type = 'button';
		showAllButton.className = 'legend-visibility-control';
		showAllButton.textContent = 'Show all';
		showAllButton.disabled = gameVersions.length === 0;
		const hideAllButton = document.createElement('button');
		hideAllButton.type = 'button';
		hideAllButton.className = 'legend-visibility-control';
		hideAllButton.textContent = 'Hide all';
		hideAllButton.disabled = gameVersions.length === 0;
		legendVisibilityControls.append(showAllButton, hideAllButton);
		legendContainer.append(legendVisibilityControls);
		const legendControls = [];

		const latestDownloadsByVersion = new Map(totalDownloads.data.datasets.map((dataset) => [
			dataset.label,
			Number(dataset.data[dataset.data.length - 1] ?? 0),
		]));
		const legendVersions = [...gameVersions].sort((a, b) => {
			const downloadDifference = latestDownloadsByVersion.get(b) - latestDownloadsByVersion.get(a);
			return downloadDifference || a.localeCompare(b, undefined, {
				numeric: true
			});
		});

		for (const version of legendVersions) {
			const totalIndex = totalDownloads.data.datasets.findIndex((dataset) => dataset.label === version);
			const deltaIndex = deltaDownloads.data.datasets.findIndex((dataset) => dataset.label === version);
			if (totalIndex === -1 || deltaIndex === -1) continue;

			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'legend-item';
			button.setAttribute('aria-pressed', 'true');
			button.setAttribute('aria-label', `Toggle ${version} in both graphs`);

			const swatch = document.createElement('span');
			swatch.className = 'legend-swatch';
			swatch.style.backgroundColor = totalDownloads.data.datasets[totalIndex].borderColor;
			swatch.setAttribute('aria-hidden', 'true');

			const label = document.createElement('span');
			label.textContent = version;
			button.append(swatch, label);

			button.addEventListener('click', () => {
				const visible = !totalDownloads.isDatasetVisible(totalIndex);
				totalDownloads.setDatasetVisibility(totalIndex, visible);
				deltaDownloads.setDatasetVisibility(deltaIndex, visible);
				button.setAttribute('aria-pressed', String(visible));
				totalDownloads.update();
				deltaDownloads.update();
			});

			legendControls.push({
				totalIndex,
				deltaIndex,
				button
			});
			legendContainer.append(button);
		}

		showAllButton.addEventListener('click', () => {
			for (const {
					totalIndex,
					deltaIndex,
					button
				}
				of legendControls) {
				totalDownloads.setDatasetVisibility(totalIndex, true);
				deltaDownloads.setDatasetVisibility(deltaIndex, true);
				button.setAttribute('aria-pressed', 'true');
			}
			totalDownloads.update();
			deltaDownloads.update();
		});

		hideAllButton.addEventListener('click', () => {
			for (const {
					totalIndex,
					deltaIndex,
					button
				}
				of legendControls) {
				totalDownloads.setDatasetVisibility(totalIndex, false);
				deltaDownloads.setDatasetVisibility(deltaIndex, false);
				button.setAttribute('aria-pressed', 'false');
			}
			totalDownloads.update();
			deltaDownloads.update();
		});

		for (const {
				totalIndex,
				deltaIndex,
				button
			}
			of legendControls) {
			const version = totalDownloads.data.datasets[totalIndex].label;
			if (!top3Versions.includes(version)) {
				totalDownloads.setDatasetVisibility(totalIndex, false);
				deltaDownloads.setDatasetVisibility(deltaIndex, false);
				button.setAttribute('aria-pressed', 'false');
			}
		}
		totalDownloads.update();
		deltaDownloads.update();
	</script>
    <!-- <script src="assets/js/maze.js"></script> -->
  <?php require __DIR__ . '/includes/footer.php'; ?>
</body>

</html>