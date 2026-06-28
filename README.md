# PrintShop

Children love taking color printouts of their drawings. But there is a need to manage them as many students will be requesting printouts at the same time. 

This is a simple web application to manage print requests from students and allow them to pay for their printouts **fairly** with [KidsBank](https://github.com/zion-school/KidsBank)

## Features
- Supports PDF, PNG, JPEG and WebP files
- Calculates ink cost **fairly** based on how much ink is used by the printout rather having a fixed cost per page.
  Examples :
  - White page will cost only `$PAPER_COST`
  - Page with text only will cost roughly cost  `$PAPER_COST + 0.1 * $INK_COST`
  - Half page color will cost a maximum of `$PAPER_COST + 0.5 * $INK_COST`

## Installation
- Install [XAMPP](https://www.apachefriends.org/index.html) or any other web server with PHP support.
- Download [as ZIP](https://github.com/zion-school/PrintShop/archive/refs/heads/main.zip) or clone the repository
- Place the files in C:\xampp\htdocs\PrintShop or the web server's root directory (Linux: `/var/www/html/PrintShop`)
- Linux requires installation of `php-gd` 
  ```
  sudo apt install php-gd
  ```

## Customization
- Edit `config.php` to change  
   - the print shop name
   - currency symbol.
   - Cost per page
   - Change upload directory
- Set `USER_INFO_DB` correctly to point to correct user login info CSV file
  Format of the CSV file should be like below:

  ```
  name,username,password
  Admin,admin,admin123
  Alice,alice,1234
  ```
  >> NOTE : Additional columns will be ignored. Only first 3 columns will be used.
  >> Format is same as used in [KidsBank](https://github.com/zion-school/KidsBank/blob/main/users.csv)

## License

MIT
