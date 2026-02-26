<?php
session_start(); // ሴሽኑን ጀምር
session_unset(); // ሁሉንም የሴሽን መረጃዎች ሰርዝ
session_destroy(); // ሴሽኑን ሙሉ በሙሉ አጥፋ

// ተጠቃሚውን ወደ ዋናው የመግቢያ ገጽ መመለስ
header("Location: index.php");
exit();
?>