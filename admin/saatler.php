<?php
header("Location: index.php?sekme=saatler" . (isset($_GET["tarih"]) ? "&tarih=" . urlencode($_GET["tarih"]) : ""));
