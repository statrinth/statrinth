<?php
$envFile = __DIR__ . '/../private_html/env.php';
if (!file_exists($envFile)) $envFile = '/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;
require_once '../private_html/statistics.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$statistics = allStatistics($conn, 0, PHP_INT_MAX); // e.g. [{"game_version":"1.20.1","downloads":9675042909,"collection_time":"2026-12-05 07:59:10"},{"game_version":"1.21.1","downloads":4667890262,"collection_time":"2026-12-05 07:59:10"}, ...]
$collection_times = array_values(array_unique($statistics ? array_map(fn($stat) => $stat['collection_time'], $statistics) : []));
$game_versions = array_values(array_unique($statistics ? array_map(fn($stat) => $stat['game_version'], $statistics) : []));

?>
<!doctype html>
<html lang="en">

<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title>Graphs</title>
	<link rel="stylesheet" href="style.css" />
</head>

<body>
	<script
		src="https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.min.js"
		integrity="sha256-PyiPTyaILCa1iTH7WGqbTzA3C13jjWncAFsL0FsI4RM="
		crossorigin="anonymous"></script>
	<canvas id="gameVersionDownloads"></canvas>
	<!--<div>
		<button id="randomize">Randomize</button>
		<button id="addDataset">Add dataset</button>
		<button id="addData">Add data</button>
		<button id="removeDataset">Remove dataset</button>
		<button id="removeData">Remove data</button>
	</div>-->

	<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
	<script>
		const statistics = <?php echo json_encode($statistics); ?>;
		const collectionTimes = <?php echo json_encode($collection_times); ?>;
		const gameVersions = <?php echo json_encode($game_versions); ?>;
		const datasets = {};

		function addToDatasets(versions = gameVersions, times = collectionTimes) {
			for (const time of times) {
				const dataForTime = statistics.filter((stat) => stat.collection_time === time);
				for (const version of versions) {
					if (!datasets[version]) datasets[version] = [];
					const statForVersion = dataForTime.find((stat) => stat.game_version === version);
					datasets[version].push(statForVersion ? statForVersion.downloads : 0);
				};
			};
		};
		addToDatasets();

		const colors = [
			"#e53935",
			"#1e88e5",
			"#43a047",
			"#fb8c00",
			"#8e24aa",
		];

		const chart = new Chart(document.getElementById("gameVersionDownloads"), {
			type: "line",
			data: {
				labels: collectionTimes,
				datasets: Object.entries(datasets).map(([key, value], index) => ({
					label: key,
					data: value,
					borderColor: colors[index % colors.length],
					backgroundColor: colors[index % colors.length] + "33",
					tension: 0,
				})),
			},
			options: {
				responsive: true,
				plugins: {
					title: {
						display: true,
						text: "Minecraft Game Version Mod Downloads Over Time",
					},
				},
			},
		});

		// document
		// 	.getElementById("randomize")
		// 	.addEventListener("click", () => {
		// 		chart.data.datasets.forEach((dataset) => {
		// 			dataset.data = randomValues(chart.data.labels.length);
		// 		});
		// 		chart.update();
		// 	});

		// document
		// 	.getElementById("addDataset")
		// 	.addEventListener("click", () => {
		// 		const index = chart.data.datasets.length;
		// 		const color = colors[index % colors.length];

		// 		chart.data.datasets.push({
		// 			label: `Dataset ${index + 1}`,
		// 			data: randomValues(chart.data.labels.length),
		// 			borderColor: color,
		// 			backgroundColor: color + "33",
		// 			tension: 0,
		// 		});
		// 		chart.update();
		// 	});

		// document.getElementById("addData").addEventListener("click", () => {
		// 	const nextMonth = new Date(
		// 		2026,
		// 		chart.data.labels.length,
		// 		1,
		// 	).toLocaleString("en", {
		// 		month: "long"
		// 	});

		// 	chart.data.labels.push(nextMonth);
		// 	chart.data.datasets.forEach((dataset) => {
		// 		dataset.data.push(Math.floor(Math.random() * 201) - 100);
		// 	});
		// 	chart.update();
		// });

		// document
		// 	.getElementById("removeDataset")
		// 	.addEventListener("click", () => {
		// 		chart.data.datasets.pop();
		// 		chart.update();
		// 	});

		// document
		// 	.getElementById("removeData")
		// 	.addEventListener("click", () => {
		// 		if (chart.data.labels.length === 0) return;

		// 		chart.data.labels.pop();
		// 		chart.data.datasets.forEach((dataset) =>
		// 			dataset.data.pop(),
		// 		);
		// 		chart.update();
		// 	});
	</script>
</body>

</html>