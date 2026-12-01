<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Internet Bill Calculator</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; }
        .form-group { margin-bottom: 15px; display: flex; align-items: center; }
        .form-group label { width: 150px; font-size: 16px; }
        .form-group input[type="text"], 
        .form-group input[type="number"], 
        .form-group select { 
            padding: 5px; width: 250px; font-size: 16px; 
        }
        .radio-group { display: flex; flex-direction: column; gap: 5px; }
        .radio-group label { display: inline; width: auto; margin-left: 5px; }
        .btn { padding: 8px 20px; font-size: 16px; cursor: pointer; margin-top: 10px; }
    </style>
</head>
<body>

    <form action="calculate.php" method="POST">
        <div class="form-group">
            <label>Client's name</label>
            <input type="text" name="client_name" value="Kamal Perera" required>
        </div>
        
        <div class="form-group">
            <label>Account number</label>
            <input type="text" name="account_number" value="905276495" required>
        </div>
        
        <div class="form-group" style="align-items: flex-start;">
            <label>Type</label>
            <div class="radio-group">
                <div>
                    <input type="radio" name="type" value="4G" id="4g">
                    <label for="4g">4G</label>
                </div>
                <div>
                    <input type="radio" name="type" value="Fiber" id="fiber" checked>
                    <label for="fiber">Fiber</label>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label>Internet Package</label>
            <select name="package">
                <option value="Basic">Basic</option>
                <option value="Web Lite">Web Lite</option>
                <option value="Any Blast" selected>Any Blast</option>
                <option value="Family Plan">Family Plan</option>
            </select>
        </div>

        <div class="form-group">
            <label>Extra GB used</label>
            <input type="number" name="extra_gb" value="54" min="0" required>
        </div>

        <button type="submit" class="btn">Calculate</button>
    </form>

</body>
</html>