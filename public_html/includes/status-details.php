<pre style="color: <?php echo $status['status'] === 'SUCCESS' ? 'green' : ($status['status'] === 'RUNNING' ? 'green' : ($status['status'] === 'IDLE' ? 'orange' : 'red')); ?>">Status: <?php echo $status['status']; ?></pre>
<pre>Phase: <?php echo $status['phase']; ?></pre>
<pre>Progress: <progress value="<?php echo $status['progress']; ?>" max="<?php echo $status['total']; ?>"></progress> <?php echo $status['progress']; ?>/<?php echo $status['total']; ?> (<?php echo round(($status['progress'] / $status['total']) * 100, 2); ?>%)</pre>
<pre>Detail: <?php echo $status['detail']; ?></pre>
<pre>Started at: <?php echo date('Y-m-d H:i:s A', strtotime($status['started_at']) - 5 * 3600); ?> (EST)</pre>
<pre>Updated at: <?php echo date('Y-m-d H:i:s A', strtotime($status['updated_at']) - 5 * 3600); ?> (EST)</pre>
